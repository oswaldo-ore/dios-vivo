<?php

namespace App\Models;

use Brick\Math\BigDecimal;
use Brick\Math\Exception\NumberFormatException;
use Brick\Math\Exception\RoundingNecessaryException;
use Brick\Math\NumberSyntax;
use Carbon\Carbon;
use Exception;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use InvalidArgumentException;

class Book extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        "date", "debe", "haber", "description", "type", "category_id", 'saldo', "user_id"
    ];

    // Legacy reports serialize these fields as JSON numbers. Ledger math uses exact inputs/raw values.
    protected $casts = ['debe' => 'double', 'haber' => 'double', 'saldo' => 'double'];

    const INGRESO = "ingreso";
    const EGRESO = "egreso";

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function moreDescription()
    {
        return $this->hasMany(MoreDescriptionBook::class);
    }

    public static function addDebeHaberBooks($request): BigDecimal
    {
        $datas = json_decode($request->books, flags: JSON_BIGINT_AS_STRING | JSON_THROW_ON_ERROR);
        $net = BigDecimal::zero();

        foreach ($datas as $data) {
            //activo y gasto => debe --> pasivo e ingresos --> haber
            $amount = self::ledgerAmount($data->amount);
            $debe = $data->type == "egreso" ? $amount : BigDecimal::zero();
            $haber = $data->type == "ingreso" ? $amount : BigDecimal::zero();
            $book = new Book([
                "date" => $data->date,
                "debe" => (string) $debe,
                "haber" => (string) $haber,
                'saldo' => (string) ($debe->isPositive() ? $debe : $haber),
                "description" => $data->description,
                "type" => $data->type,
                "category_id" => $data->category_id,
                "user_id" => Auth::user()->id,
            ]);
            $book->save();
            $moreDescription = [];
            $dataMore = json_decode(json_encode($data->more_description),true);
            foreach ($dataMore as $dataM) {
                $moreDescription[] = [
                    'nombre' => $dataM['name'],
                    'precio' => $dataM['price'],
                    "created_at" => Carbon::now(),
                    "updated_at" => Carbon::now(),
                    'book_id' => $book->id,
                ];
            }
            MoreDescriptionBook::insert($moreDescription);

            $net = $net->plus($haber)->minus($debe);
        }

        return $net;
    }

    private static function ledgerAmount(mixed $value): BigDecimal
    {
        if (is_float($value)) {
            // At this magnitude a decoded numeric token may already have lost cents.
            if (!is_finite($value) || abs($value) >= 70_368_744_177_664) {
                throw new InvalidArgumentException('Envíe el monto como texto decimal para conservar los centavos.');
            }
            $value = json_encode($value, JSON_THROW_ON_ERROR);
        }

        if (!is_int($value) && !is_string($value)) {
            throw new InvalidArgumentException('Monto inválido.');
        }

        try {
            $amount = BigDecimal::parse(trim((string) $value), NumberSyntax::SCIENTIFIC, 100)->toScale(2);
        } catch (NumberFormatException|RoundingNecessaryException) {
            throw new InvalidArgumentException('Monto inválido: use un valor exacto en centavos.');
        }

        if ($amount->abs()->isGreaterThan('9999999999999999.99')) {
            throw new InvalidArgumentException('El monto excede el rango permitido.');
        }

        return $amount;
    }

    public static function transfer($category_id, $amount, ?string $businessId)
    {
        $business = Business::ledgerBusiness($businessId);
        $exactAmount = self::ledgerAmount($amount);
        $balance = (string) $business->getRawOriginal('saldo_total');
        if ($exactAmount->isGreaterThan($balance)) {
            throw new Exception("No se pudo completar la transferencia porque la cantidad es mayor al saldo total, Saldo total: ".$balance, 1);
        }
        $category = Category::getCategoryTransferWithdrawal();
        $cate = Category::findOrFail($category_id);
        $book = new Book([
            "date" => Carbon::now(),
            "debe" => (string) $exactAmount,
            "haber" => 0,
            'saldo' => (string) $exactAmount,
            "description" => "Retiro la cantidad de ".$amount." para el abono a la categoría: ".$cate->name,
            "type" => "egreso",
            "category_id" => $category->id,
            "user_id" => Auth::user()->id,
        ]);
        $book->save();
        $description = "Abono la cantidad de ".$amount." a la categoría: ".$cate->name;
        $admissionBook = new Book([
            "date" => Carbon::now(),
            "debe" => 0,
            "haber" => (string) $exactAmount,
            'saldo' => (string) $exactAmount,
            "description" => $description,
            "type" => "ingreso",
            "category_id" => $category_id,
            "user_id" => Auth::user()->id,
        ]);
        $admissionBook->save();
        $transaction = Transaction::createTransaction($description,$amount,$admissionBook->id);
        return $transaction;
    }

    public static function getDetailsOfBookInRangeDate($dateStar, $dateEnd, $categoryId)
    {
        if ($categoryId == 0) {
            $books = Book::with(['category' => function($query){
                $query->withTrashed()->select('id','name','deleted_at');
            }])
                ->with('moreDescription')
                ->where("date", ">=", $dateStar)
                ->where('date', '<=', $dateEnd)
                ->orderBy("date", "desc")
                ->get();
        } else {
            $categoryIds = [$categoryId];
            if ($categoryId == 1 || $categoryId == 2) {
                $categoryIds = Category::find($categoryId)->categories->pluck('id')->toArray();
            }
            $books = Book::where("date", ">=", $dateStar)
                ->where('date', '<=', $dateEnd)
                ->with("category:id,name")
                ->with('moreDescription')
                ->orderBy("date", "desc")
                ->whereIn('category_id', $categoryIds)
                ->get();
        }
        return $books;
    }

    public static function getTotalIngresoEgresoBooksInRangeDate($dateStart, $dateEnd, $categoryId)
    {
        if ($categoryId == 0) {
            $total = Book::where("date", ">=", $dateStart)
                ->where('date', '<=', $dateEnd)
                ->selectRaw("sum(CASE WHEN type = 'ingreso' THEN haber ELSE 0 END ) as total_ingreso")
                ->selectRaw("sum(CASE WHEN type = 'egreso' THEN debe ELSE 0 END ) as total_egreso")
                ->selectRaw("cast(sum(haber)-sum(debe) as decimal(20,2)) as total ")
                ->first()->toArray();
        } else {
            $categoryIds = [$categoryId];
            if ($categoryId == 1 || $categoryId == 2) {
                $categoryIds = Category::find($categoryId)->categories->pluck('id')->toArray();
            }
            $total = Book::where("date", ">=", $dateStart)
                ->where('date', '<=', $dateEnd)
                ->selectRaw("sum(CASE WHEN type = 'ingreso' THEN haber ELSE 0 END ) as total_ingreso")
                ->selectRaw("sum(CASE WHEN type = 'egreso' THEN debe ELSE 0 END ) as total_egreso")
                ->selectRaw("cast(sum(haber)-sum(debe) as decimal(20,2)) as total ")
                ->whereIn('category_id', $categoryIds)
                ->first()
                ->toArray();
        }
        return $total;
    }
    // get first year
    public static function getYearOfFirstRecord(){
        return Book::selectRaw('MIN(date) as min_year')->first()->min_year;
    }

    public static function getYearOfLastRecord(){
        return Book::selectRaw('MAX(date) as max_year')->first()->max_year;
    }

    //get details of books by year
    public static function getDetailsOfBooksByYear($request){
        $year = $request->year;
        $category_id = $request->category_id;
        $show_category = $request->show_category;

        //todas las categorias
        $books = Book::whereYear('date','=',$year);
        if($category_id > 0){
            $categories_id =[$category_id];
            if($category_id == 1 || $category_id == 2){
                $categories_id = Category::withTrashed()->find($category_id)->categories->pluck('id')->toArray();
            }
            $books->whereIn('category_id',$categories_id)->selectRaw('category_id')->groupBy('category_id')->orderBy('category_id')->with('category:id,name');
        }
        if($show_category == 1 && $category_id == 0 ){
            $books->selectRaw('category_id')->groupBy('category_id')->with('category:id,name');
        }

        $books->selectRaw("
            count('id') as amount,
            DATE_FORMAT(date,'%Y-%m') as new_date,
            cast( sum(haber) as decimal(20,2)) as haber,
            cast( sum(debe) as decimal(20,2)) as debe,
            cast( (sum(haber)- sum(debe))  as decimal(20,2))as balance_sum_debe_haber,
            cast( sum(IF(type = 'ingreso',saldo,0)) as decimal(20,2)) as haber_saldo,
            cast( sum(IF(type = 'egreso',saldo,0)) as decimal(20,2)) as debe_saldo,
            cast( (sum(IF(type = 'ingreso',saldo,0)) - sum(IF(type = 'egreso',saldo,0))) as decimal(20,2)) as total_saldo
        ")->groupBy('new_date')->orderBy('new_date');
        //todas las categorias

        return $books->get();
    }

    public static function getDetailsOfBooksByMonthsAll(){

        $books = Book::selectRaw("
            count('id') as amount,
            DATE_FORMAT(date,'%m-%Y') as new_date,
            cast( sum(haber) as decimal(20,2)) as haber,
            cast( sum(debe) as decimal(20,2)) as debe,
            cast( (sum(haber)- sum(debe))  as decimal(20,2))as balance_sum_debe_haber,
            cast( sum(IF(type = 'ingreso',saldo,0)) as decimal(20,2)) as haber_saldo,
            cast( sum(IF(type = 'egreso',saldo,0)) as decimal(20,2)) as debe_saldo,
            cast( (sum(IF(type = 'ingreso',saldo,0)) - sum(IF(type = 'egreso',saldo,0))) as decimal(20,2)) as total_saldo
        ")
        ->orderBy('new_date')
        ->groupBy('new_date')
        ->get();
        return $books;
    }
    public static function getDetailsOfBooksByYearAll(){

        $books = Book::selectRaw("
            count('id') as amount,
            DATE_FORMAT(date,'%Y') as new_date,
            cast( sum(haber) as decimal(20,2)) as haber,
            cast( sum(debe) as decimal(20,2)) as debe,
            cast( (sum(haber)- sum(debe))  as decimal(20,2))as balance_sum_debe_haber,
            cast( sum(IF(type = 'ingreso',saldo,0)) as decimal(20,2)) as haber_saldo,
            cast( sum(IF(type = 'egreso',saldo,0)) as decimal(20,2)) as debe_saldo,
            cast( (sum(IF(type = 'ingreso',saldo,0)) - sum(IF(type = 'egreso',saldo,0))) as decimal(20,2)) as total_saldo
        ")
        ->orderBy('new_date')
        ->groupBy('new_date')
        ->get();
        return $books;
    }

    public static function getTotalForYear($year){
        $books = Book::whereYear('date', '=', $year)->selectRaw("
            count('id') as amount,
            DATE_FORMAT(date,'%Y') as new_date,
            cast( sum(haber) as decimal(20,2)) as haber,
            cast( sum(debe) as decimal(20,2)) as debe,
            cast( (sum(haber)- sum(debe))  as decimal(20,2))as balance_sum_debe_haber,
            cast( sum(IF(type = 'ingreso',saldo,0)) as decimal(20,2)) as haber_saldo,
            cast( sum(IF(type = 'egreso',saldo,0)) as decimal(20,2)) as debe_saldo,
            cast( (sum(IF(type = 'ingreso',saldo,0)) - sum(IF(type = 'egreso',saldo,0))) as decimal(20,2)) as total_saldo
        ")
        ->orderBy('new_date')
        ->groupBy('new_date')
        ->first();
        return $books;
    }

    public static function totalBalanceUpToThePreviousYear($year){
        $books = Book::whereYear('date', '<=', $year)->selectRaw("
            count('id') as amount,
            DATE_FORMAT(date,'%Y') as new_date,
            cast( sum(haber) as decimal(20,2)) as haber,
            cast( sum(debe) as decimal(20,2)) as debe,
            cast( (sum(haber)- sum(debe))  as decimal(20,2))as balance_sum_debe_haber,
            cast( sum(IF(type = 'ingreso',saldo,0)) as decimal(20,2)) as haber_saldo,
            cast( sum(IF(type = 'egreso',saldo,0)) as decimal(20,2)) as debe_saldo,
            cast( (sum(IF(type = 'ingreso',saldo,0)) - sum(IF(type = 'egreso',saldo,0))) as decimal(20,2)) as total_saldo
        ")
        ->orderBy('new_date')
        ->groupBy('new_date')
        ->get();
        $total = 0;
        foreach ($books as $book) {
            $total+= $book->total_saldo;
        }
        return (object)[
            'last_year' => $year,
            'total' => $total,
        ];
    }

    public static function getAllYearWithoutYearNow(){
        $yearNow = Carbon::now()->format('Y');
        $years = Book::whereYear('date','!=',$yearNow)
        ->selectRaw("DATE_FORMAT(date,'%Y') as new_date")
        ->groupBy('new_date')
        ->get()
        ->pluck('new_date')
        ->toArray();
        return $years;
    }

    public static function lastRecordedDate(){
        $min = self::min('date');
        $max = self::max('date');
        if(is_null($min) || is_null($max)){
            return null;
        }
        return (object)[
            "min" => $min,
            "max" => $max,
        ];
    }
}
