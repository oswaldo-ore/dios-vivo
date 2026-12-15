<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterMovementBatchRequest;
use App\Models\Book;
use App\Models\Category;
use App\Models\Transaction;
use App\Modules\Finance\Application\Movements\Actions\RegisterMovementBatchAction;
use App\Modules\Finance\Application\Movements\DTOs\RegisterMovementBatchDTO;
use App\Modules\Finance\Domain\Contracts\BusinessRepositoryInterface;
use Illuminate\Http\Request;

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
            $saldo = $this->registerBatch->execute(
                RegisterMovementBatchDTO::from($request->validated()),
                (string) $request->user()->getRawOriginal('id'),
            );
            if($request->ajax()){
                return response()->json(['message'=> "Registros agregados correctamente.",'data' => (float) $saldo]);
            }
            return back()->with("success", "Registros agregados correctamente.");
        } catch (\Throwable $th) {
            if($request->ajax()){
                return response()->json(['message'=> $th->getMessage()],403);
            }
            return back()->with("error","No se pudo completar la operación".$th->getMessage());
        }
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
            $transaction = $this->businesses->run(function () use ($request): mixed {
                return Book::transfer($request->category_id, $request->amount, $this->businesses->lockFirst());
            });
            return response()->json(['message'=> "Transferencia a sido completada correctamente.",'data'=>$transaction]);
        } catch (\Throwable $th) {
            return response()->json(['message'=> $th->getMessage()],403);
        }
    }

}
