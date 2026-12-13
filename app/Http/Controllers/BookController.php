<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\Business;
use App\Models\Category;
use App\Models\Transaction;
use App\Modules\Finance\Domain\Contracts\BusinessRepositoryInterface;
use Brick\Math\BigDecimal;
use Illuminate\Http\Request;

class BookController extends Controller
{
    public function __construct(private readonly BusinessRepositoryInterface $businesses) {}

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


    public function store(Request $request)
    {
        try {
            $saldo = $this->businesses->run(function () use ($request): BigDecimal {
                $businessId = $this->businesses->lockFirst();
                $saldo = Book::addDebeHaberBooks($request);
                Business::updateSaldoTotal($businessId, $saldo);

                return $saldo;
            });
            if($request->ajax()){
                return response()->json(['message'=> "Registros agregados correctamente.",'data' => (float) (string) $saldo]);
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
