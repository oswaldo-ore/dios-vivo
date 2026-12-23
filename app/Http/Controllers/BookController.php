<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterMovementBatchRequest;
use App\Models\Book;
use App\Models\Category;
use App\Models\Transaction;
use App\Modules\Finance\Application\Movements\Actions\RegisterMovementBatchAction;
use App\Modules\Finance\Domain\Contracts\BusinessRepositoryInterface;
use App\Modules\Finance\Domain\Exceptions\MovementWriteRejected;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Throwable;

class BookController extends Controller
{
    public function __construct(
        private readonly BusinessRepositoryInterface $businesses,
        private readonly RegisterMovementBatchAction $registerBatch,
    ) {}

    public function index()
    {
        $categories = Category::whereNull('category_id')->with(['categories'=> function($query){
            return $query->where('is_enabled',true);
        }])->get();
        return view('admin.book.index', compact('categories'));
    }


    public function create()
    {
        //
    }


    public function store(RegisterMovementBatchRequest $request)
    {
        try {
            $result = $this->registerBatch->execute($request->toDto(), allowMissingBusiness: true);
            if($request->ajax()){
                return response()->json(['message' => 'Registros agregados correctamente.', 'data' => $result->net]);
            }
            return back()->with("success", "Registros agregados correctamente.");
        } catch (Throwable $failure) {
            if ($failure instanceof MovementWriteRejected && $failure->reason === 'idempotency_conflict') {
                return $this->bookStoreFailure(
                    $request,
                    'La clave de guardado ya se utilizó para un lote diferente.',
                    JsonResponse::HTTP_CONFLICT,
                );
            }

            // Query exceptions can contain bound ledger descriptions and other private values.
            Log::error('No se pudo registrar el lote de movimientos.', ['exception_type' => $failure::class]);

            return $this->bookStoreFailure($request, 'No se pudieron registrar los movimientos.');
        }
    }

    private function bookStoreFailure(
        Request $request,
        string $message,
        int $status = JsonResponse::HTTP_INTERNAL_SERVER_ERROR,
    ): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => $message], $status);
        }

        return back()->with('error', $message);
    }

    public function transferIndex(){
        try {
            $category = Category::getIncomeCategory();
            $transactions = Transaction::all();
            return view('admin.transfermoney.index',compact('category','transactions'));
        } catch (\Throwable $th) {
        }
    }

    public function transferSave(Request $request){
        try {
            $actorId = (string) $request->user()->getRawOriginal('id');
            $transaction = $this->businesses->run(function () use ($request, $actorId): mixed {
                return Book::transfer($request->category_id, $request->amount, $this->businesses->lockFirst(), $actorId);
            });
            return response()->json(['message'=> "Transferencia a sido completada correctamente.",'data'=>$transaction]);
        } catch (\Throwable $th) {
            return response()->json(['message'=> $th->getMessage()],403);
        }
    }

}
