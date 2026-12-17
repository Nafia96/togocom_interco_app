<?php

namespace App\Http\Controllers;

use Session;
use Carbon\Carbon;
use App\Models\User;
use App\Models\Resum;
use App\Models\Invoice;
use App\Models\Journal;
use App\Models\Rcredit;
use App\Models\Operator;
use App\Models\Measure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Pagination\LengthAwarePaginator;

class HomeController extends Controller
{
    //
    public function index(Request $request)
    {

        if ($request->isMethod('post')) {
            $data = $request->input();

            if (User::where(['login' => $data['login']])->first()) {
                $currentUser = User::where(['login' => $data['login']])->first();
                //dd($currentUser);
                if (Hash::check($data['password'], $currentUser->password)) {

                    if ($currentUser->is_delete == 0) {

                        session(
                            [
                                'id' => $currentUser->id,
                                'type_user' => $currentUser->type_user,
                                'email' => $currentUser->email,
                            ]
                        );
                        Journal::create([
                            'action' => "Connexion à la plateforme",
                            'user_id' => $currentUser->id,
                        ]);

                        if ($currentUser->type_user == 6) {

                            return redirect('lunchpadb');
                        } else {

                            return redirect('launchpad');
                        }
                    } else {

                        return redirect()->back()->with('error', "Compte bloqué, Veuillez contacter votre administation")->withInput();
                    }
                } else {
                    return redirect()->back()->with('error', 'Votre mot de passe est invalide')->withInput();
                }
            } else {
                return redirect()->back()->with('error', 'Nom utilisateur incorrecte! Veuillez réessayer')->withInput();
            }
        }
        return view('index');
    }

    public function forgot_password(Request $request)
    {
        //dd('ok');
        if (session('id') != null) {
            return view('forgot_password');
        }
        return view('index');
    }

    public function update_password()
    {
        //dd('ok');
        if (session('id') != null) {
            return view('update_password');
        }
        return view('index');
    }

    public function update_password_save(Request $request)
    {
        //dd('ok');
        if (session('id') != null) {

        $request->validate([
            'old_password' => 'required',
            'password' => '|required|min:8|regex:/[@$.!%*#?&]/|confirmed',
            'password_confirmation' => 'required',
        ]);

        $data = $request->all();

        $id = session('id');

        $currentUser = User::where('id', $id)->first();

        if (Hash::check($data['old_password'], $currentUser->password)) {

            User::where(['id' => $id])->update([
                'password' => bcrypt($data['password']),
            ]);

            return redirect('/')->with('success', 'Mot de passe réinitialisé avec succès');
        } else {

            return redirect()->back()->with('error', 'Encien Mot de passe incorrect! Veuillez réessayer');
        }
        }
        return view('index');
    }

    public function dashboard(Request $request)
    {

        if (session('id') != null) {

            $user = User::where(['id' => session('id')])->first();

            if ($user->type_user == 0) {

                $sum_of_user = User::where(['is_delete' => 0])->get()->count();
                $sum_of_ope = Operator::where(['is_delete' => 0])->get()->count();
                $sum_of_ope_cdeao = Operator::where(['is_delete' => 0, 'cedeao' => 1])->get()->count();
                $sum_of_ope_afrique = Operator::where(['is_delete' => 0, 'afrique' => 1])->get()->count();
                $sum_of_invoice = Invoice::where(['is_delete' => 0])->get()->count();

                $sum_of_invoice_month = Invoice::whereYear('created_at', '=', date('Y'))
                    ->whereMonth('created_at', '=', date('m'))
                    ->whereIs_delete(0)
                    ->orderBy('updated_at', 'DESC')
                    ->get()
                    ->count();

                /*    $result = Resum::selectRaw('year(periodDate) year, monthname(periodDate) month, SUM(debt_cfa) as total_debt')
                ->groupBy('year', 'month')
                ->orderBy('year', 'desc')
                ->get(); */

                $year_befors = Resum::selectRaw('year(periodDate) year, month(periodDate) month, SUM(debt_cfa) as total_debt, SUM(receivable_cfa) as total_receivable')
                    ->whereYear('periodDate', '=', date('Y') - 1)
                    ->whereIs_delete(0)
                    ->groupBy('year', 'month')
                    ->orderBy('month', 'asc')
                    ->get();

                $results = Resum::selectRaw('year(periodDate) year, month(periodDate) month, SUM(debt_cfa) as total_debt, SUM(receivable_cfa) as total_receivable')
                    ->whereYear('periodDate', '=', date('Y'))
                    ->whereIs_delete(0)
                    ->groupBy('year', 'month')
                    ->orderBy('month', 'asc')
                    ->get();

                $curent_year_result = Resum::selectRaw('year(periodDate) year, SUM(debt_cfa) as total_year_debt, SUM(receivable_cfa) as total_year_receivable')
                    ->whereYear('periodDate', '=', date('Y'))
                    ->whereIs_delete(0)
                    ->groupBy('year')
                    ->first();

                $curent_year_befor_result = Resum::selectRaw('year(periodDate) year, SUM(debt_cfa) as total_year_debt, SUM(receivable_cfa) as total_year_receivable')
                    ->whereYear('periodDate', '=', date('Y') - 1)
                    ->whereIs_delete(0)
                    ->groupBy('year')
                    ->first();

                $recouvrement_results = Resum::selectRaw('year(periodDate) year, month(periodDate) month, SUM(incoming_payement_cfa) as total_incoming_payement')
                    ->whereYear('periodDate', '=', date('Y'))
                    ->whereIs_delete(0)
                    ->groupBy('year', 'month')
                    ->orderBy('month', 'asc')
                    ->get();

                $curent_year_recouvrement = Resum::selectRaw('year(periodDate) year, SUM(incoming_payement_cfa) as total_year_incoming_payement')
                    ->whereYear('periodDate', '=', date('Y'))
                    ->whereIs_delete(0)
                    ->groupBy('year')
                    ->first();

                $volumEntrant_results = Invoice::selectRaw('year(periodDate) year, month(periodDate) month, SUM(call_volume) as volume')
                    ->whereYear('periodDate', '=', date('Y'))
                    ->whereTgc_invoice(1)
                    ->whereIs_delete(0)
                    ->groupBy('year', 'month')
                    ->orderBy('month', 'asc')
                    ->get();

                $volumEntrantBefor_results = Invoice::selectRaw('year(periodDate) year, month(periodDate) month, SUM(call_volume) as volume')
                    ->whereYear('periodDate', '=', date('Y') - 1)
                    ->whereTgc_invoice(1)
                    ->whereIs_delete(0)
                    ->groupBy('year', 'month')
                    ->orderBy('month', 'asc')
                    ->get();

                $volumSortant_results = Invoice::selectRaw('year(periodDate) year, month(periodDate) month, SUM(call_volume) as volume')
                    ->whereYear('periodDate', '=', date('Y'))
                    ->whereTgc_invoice(2)
                    ->whereIs_delete(0)
                    ->groupBy('year', 'month')
                    ->orderBy('month', 'asc')
                    ->get();

                $volumSortantBefor_results = Invoice::selectRaw('year(periodDate) year, month(periodDate) month, SUM(call_volume) as volume')
                    ->whereYear('periodDate', '=', date('Y') - 1)
                    ->whereTgc_invoice(2)
                    ->whereIs_delete(0)
                    ->groupBy('year', 'month')
                    ->orderBy('month', 'asc')
                    ->get();

                $comparaison_current_month = Resum::selectRaw('year(resum.periodDate) year, month(resum.periodDate) month, operator.name as operator_name , SUM(receivable_cfa) as total_receivable')
                    ->join('operator', 'resum.id_operator', '=', 'operator.id')
                    ->whereYear('periodDate', '=', date('Y'))
                    ->whereMonth('periodDate', '=', date('m'))
                    ->where('resum.is_delete', 0)
                    ->where('operator.is_delete', 0)
                    ->where('operator.afrique', 0)
                    ->groupBy('year', 'month', 'operator_name')
                    ->orderBy('month', 'asc')
                    ->get();

                $comparaison_month_befor = Resum::selectRaw('year(resum.periodDate) year, month(resum.periodDate) month, operator.name as operator_name , SUM(receivable_cfa) as total_receivable')
                    ->join('operator', 'resum.id_operator', '=', 'operator.id')
                    ->whereYear('periodDate', '=', date('Y'))
                    ->whereMonth('periodDate', '=', date('m') - 1)
                    ->where('resum.is_delete', 0)
                    ->where('operator.is_delete', 0)

                    ->where('operator.afrique', 0)
                    ->groupBy('year', 'month', 'operator_name')
                    ->orderBy('month', 'asc')
                    ->get();

                $comparaison_current_month_afq = Resum::selectRaw('year(resum.periodDate) year, month(resum.periodDate) month, operator.name as operator_name , SUM(receivable_cfa) as total_receivable')
                    ->join('operator', 'resum.id_operator', '=', 'operator.id')
                    ->whereYear('periodDate', '=', date('Y'))
                    ->whereMonth('periodDate', '=', date('m'))
                    ->where('resum.is_delete', 0)
                    ->where('operator.is_delete', 0)

                    ->where('operator.afrique', 1)
                    ->groupBy('year', 'month', 'operator_name')
                    ->orderBy('month', 'asc')
                    ->get();

                $comparaison_month_befor_afq = Resum::selectRaw('year(resum.periodDate) year, month(resum.periodDate) month, operator.name as operator_name , SUM(receivable_cfa) as total_receivable')
                    ->join('operator', 'resum.id_operator', '=', 'operator.id')
                    ->whereYear('periodDate', '=', date('Y'))
                    ->whereMonth('periodDate', '=', date('m') - 1)
                    ->where('resum.is_delete', 0)
                    ->where('operator.is_delete', 0)

                    ->where('operator.afrique', 1)
                    ->groupBy('year', 'month', 'operator_name')
                    ->orderBy('month', 'asc')
                    ->get();

                $operators = Operator::where('is_delete', 0)
                    ->orderBy('created_at', 'DESC')
                    ->get();
                //  dd($comparaison_month_befor);

                return view('no_dashboard', compact('operators', 'comparaison_current_month_afq', 'comparaison_month_befor_afq', 'comparaison_month_befor', 'comparaison_current_month', 'sum_of_ope_afrique', 'volumEntrant_results', 'volumEntrantBefor_results', 'volumSortant_results', 'volumSortantBefor_results', 'curent_year_befor_result', 'year_befors', 'curent_year_recouvrement', 'recouvrement_results', 'curent_year_result', 'results', 'sum_of_user', 'sum_of_ope', 'sum_of_ope_cdeao', 'sum_of_invoice', 'sum_of_invoice_month'))->render();
            } elseif ($user->type_user == 3 || $user->type_user == 2 || $user->type_user == 1) {

                $sum_of_user = User::where(['is_delete' => 0])->get()->count();
                $sum_of_ope = Operator::where(['is_delete' => 0])->get()->count();
                $sum_of_ope_cdeao = Operator::where(['is_delete' => 0, 'cedeao' => 1])->get()->count();
                $sum_of_ope_afrique = Operator::where(['is_delete' => 0, 'afrique' => 1])->get()->count();
                $sum_of_invoice = Invoice::where(['is_delete' => 0])->get()->count();

                $sum_of_invoice_month = Invoice::whereYear('created_at', '=', date('Y'))
                    ->whereMonth('created_at', '=', date('m'))
                    ->whereIs_delete(0)
                    ->orderBy('updated_at', 'DESC')
                    ->get()
                    ->count();

                /*    $result = Resum::selectRaw('year(periodDate) year, monthname(periodDate) month, SUM(debt_cfa) as total_debt')
                ->groupBy('year', 'month')
                ->orderBy('year', 'desc')
                ->get(); */

                $year_befors = Resum::selectRaw('year(periodDate) year, month(periodDate) month, SUM(debt_cfa) as total_debt, SUM(receivable_cfa) as total_receivable')
                    ->whereYear('periodDate', '=', date('Y') - 1)
                    ->whereIs_delete(0)
                    ->groupBy('year', 'month')
                    ->orderBy('month', 'asc')
                    ->get();

                $results = Resum::selectRaw('year(periodDate) year, month(periodDate) month, SUM(debt_cfa) as total_debt, SUM(receivable_cfa) as total_receivable')
                    ->whereYear('periodDate', '=', date('Y'))
                    ->whereIs_delete(0)
                    ->groupBy('year', 'month')
                    ->orderBy('month', 'asc')
                    ->get();

                $curent_year_result = Resum::selectRaw('year(periodDate) year, SUM(debt_cfa) as total_year_debt, SUM(receivable_cfa) as total_year_receivable')
                    ->whereYear('periodDate', '=', date('Y'))
                    ->whereIs_delete(0)
                    ->groupBy('year')
                    ->first();

                $curent_year_befor_result = Resum::selectRaw('year(periodDate) year, SUM(debt_cfa) as total_year_debt, SUM(receivable_cfa) as total_year_receivable')
                    ->whereYear('periodDate', '=', date('Y') - 1)
                    ->whereIs_delete(0)
                    ->groupBy('year')
                    ->first();

                $recouvrement_results = Resum::selectRaw('year(periodDate) year, month(periodDate) month, SUM(incoming_payement_cfa) as total_incoming_payement')
                    ->whereYear('periodDate', '=', date('Y'))
                    ->whereIs_delete(0)
                    ->groupBy('year', 'month')
                    ->orderBy('month', 'asc')
                    ->get();

                $curent_year_recouvrement = Resum::selectRaw('year(periodDate) year, SUM(incoming_payement_cfa) as total_year_incoming_payement')
                    ->whereYear('periodDate', '=', date('Y'))
                    ->whereIs_delete(0)
                    ->groupBy('year')
                    ->first();

                $volumEntrant_results = Invoice::selectRaw('year(periodDate) year, month(periodDate) month, SUM(call_volume) as volume')
                    ->whereYear('periodDate', '=', date('Y'))
                    ->whereTgc_invoice(1)
                    ->whereIs_delete(0)
                    ->groupBy('year', 'month')
                    ->orderBy('month', 'asc')
                    ->get();

                $volumEntrantBefor_results = Invoice::selectRaw('year(periodDate) year, month(periodDate) month, SUM(call_volume) as volume')
                    ->whereYear('periodDate', '=', date('Y') - 1)
                    ->whereTgc_invoice(1)
                    ->whereIs_delete(0)
                    ->groupBy('year', 'month')
                    ->orderBy('month', 'asc')
                    ->get();

                $volumSortant_results = Invoice::selectRaw('year(periodDate) year, month(periodDate) month, SUM(call_volume) as volume')
                    ->whereYear('periodDate', '=', date('Y'))
                    ->whereTgc_invoice(2)
                    ->whereIs_delete(0)
                    ->groupBy('year', 'month')
                    ->orderBy('month', 'asc')
                    ->get();

                $volumSortantBefor_results = Invoice::selectRaw('year(periodDate) year, month(periodDate) month, SUM(call_volume) as volume')
                    ->whereYear('periodDate', '=', date('Y') - 1)
                    ->whereTgc_invoice(2)
                    ->whereIs_delete(0)
                    ->groupBy('year', 'month')
                    ->orderBy('month', 'asc')
                    ->get();

                $comparaison_current_month = Resum::selectRaw('year(resum.periodDate) year, month(resum.periodDate) month, operator.name as operator_name , SUM(receivable_cfa) as total_receivable')
                    ->join('operator', 'resum.id_operator', '=', 'operator.id')
                    ->whereYear('periodDate', '=', date('Y'))
                    ->whereMonth('periodDate', '=', date('m'))
                    ->where('resum.is_delete', 0)
                    ->where('operator.is_delete', 0)
                    ->where('operator.afrique', 0)
                    ->groupBy('year', 'month', 'operator_name')
                    ->orderBy('month', 'asc')
                    ->get();

                $comparaison_month_befor = Resum::selectRaw('year(resum.periodDate) year, month(resum.periodDate) month, operator.name as operator_name , SUM(receivable_cfa) as total_receivable')
                    ->join('operator', 'resum.id_operator', '=', 'operator.id')
                    ->whereYear('periodDate', '=', date('Y'))
                    ->whereMonth('periodDate', '=', date('m') - 1)
                    ->where('resum.is_delete', 0)
                    ->where('operator.is_delete', 0)

                    ->where('operator.afrique', 0)
                    ->groupBy('year', 'month', 'operator_name')
                    ->orderBy('month', 'asc')
                    ->get();

                $comparaison_current_month_afq = Resum::selectRaw('year(resum.periodDate) year, month(resum.periodDate) month, operator.name as operator_name , SUM(receivable_cfa) as total_receivable')
                    ->join('operator', 'resum.id_operator', '=', 'operator.id')
                    ->whereYear('periodDate', '=', date('Y'))
                    ->whereMonth('periodDate', '=', date('m'))
                    ->where('resum.is_delete', 0)
                    ->where('operator.is_delete', 0)

                    ->where('operator.afrique', 1)
                    ->groupBy('year', 'month', 'operator_name')
                    ->orderBy('month', 'asc')
                    ->get();

                $comparaison_month_befor_afq = Resum::selectRaw('year(resum.periodDate) year, month(resum.periodDate) month, operator.name as operator_name , SUM(receivable_cfa) as total_receivable')
                    ->join('operator', 'resum.id_operator', '=', 'operator.id')
                    ->whereYear('periodDate', '=', date('Y'))
                    ->whereMonth('periodDate', '=', date('m') - 1)
                    ->where('resum.is_delete', 0)
                    ->where('operator.is_delete', 0)

                    ->where('operator.afrique', 1)
                    ->groupBy('year', 'month', 'operator_name')
                    ->orderBy('month', 'asc')
                    ->get();


                $operators = Operator::where('is_delete', 0)
                    ->orderBy('created_at', 'DESC')
                    ->get();

                //  dd($comparaison_month_befor);

                return view('dashboard', compact('operators', 'comparaison_current_month_afq', 'comparaison_month_befor_afq', 'comparaison_month_befor', 'comparaison_current_month', 'sum_of_ope_afrique', 'volumEntrant_results', 'volumEntrantBefor_results', 'volumSortant_results', 'volumSortantBefor_results', 'curent_year_befor_result', 'year_befors', 'curent_year_recouvrement', 'recouvrement_results', 'curent_year_result', 'results', 'sum_of_user', 'sum_of_ope', 'sum_of_ope_cdeao', 'sum_of_invoice', 'sum_of_invoice_month'))->render();
            }
        }
        return view('index');
    }



    public function lunchpade(Request $request)
    {
        //dd('ok');
        if (session('id') != null) {

            $operators = Operator::where(['is_delete' => 0])->get()->count();

            return view('lunchpad', compact('operators'))->render();
        }
    }

    public function lunchpadb(Request $request)
    {
        //dd('ok');
        if (session('id') != null) {

            return view('lunchpadb');
        }
    }

    public function national()
    {
        //dd(session('id'));
        if (session('id') != null) {

            $directionVariants = static function (string $direction): array {
                $variants = [$direction];

                foreach (['->', '-', '_', ' ', '/'] as $separator) {
                    $variants[] = str_replace('->', $separator, $direction);
                }

                $variants[] = str_replace('->', '', $direction);

                return array_values(array_unique($variants));
            };

            $operatorDirections = [
                'tgt' => ['TGT->TGC', 'TGT->MAT'],
                'tgc' => ['TGC->TGT', 'TGC->MAT'],
                'mat' => ['MAT->TGT', 'MAT->TGC'],
            ];

            $measureCounts = [];
            $pendingMeasureCounts = [];
            $currentYear = date('Y');
            $monthlyMeasureCounts = array_fill_keys(
                array_keys($operatorDirections),
                array_fill(0, 12, 0)
            );
            $operatorByDirection = [];

            foreach ($operatorDirections as $operator => $directions) {
                $variants = array_merge(...array_map($directionVariants, $directions));
                $query = Measure::whereIn('direction', $variants);

                $measureCounts[$operator] = (clone $query)->count();
                $pendingMeasureCounts[$operator] = (clone $query)
                    ->whereNull('traffic_validated')
                    ->count();

                foreach ($variants as $variant) {
                    $operatorByDirection[$variant] = $operator;
                }
            }

            $currentYearMeasures = Measure::query()
                ->select(['period', 'direction'])
                ->where('period', 'like', $currentYear . '-%')
                ->get();

            foreach ($currentYearMeasures as $measure) {
                $operator = $operatorByDirection[$measure->direction] ?? null;
                $month = (int) substr((string) $measure->period, 5, 2);

                if ($operator !== null && $month >= 1 && $month <= 12) {
                    $monthlyMeasureCounts[$operator][$month - 1]++;
                }
            }

            $monthLabels = [
                'Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin',
                'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre',
            ];

            return view('national.national', compact(
                'measureCounts',
                'pendingMeasureCounts',
                'currentYear',
                'monthlyMeasureCounts',
                'monthLabels'
            ));
        }

        return view('index');
    }
    public function billing3(Request $request)
    {
        //dd('ok');
        if (session('id') != null) {
        // Construire la requête de base
        $query = DB::table('billing_stat')
            ->select(
                'direction',
                'carrier_name',
                DB::raw('DATE(start_date) as periode'),
                DB::raw('SUM(CAST(REPLACE(minutes, ",", ".") AS DECIMAL(10,2))) as minutes'),
                DB::raw('SUM(CAST(REPLACE(amount_cfa, ",", "") AS DECIMAL(15,2))) as amount_cfa')
            )
            ->groupBy('direction', 'carrier_name', DB::raw('DATE(start_date)'))
            ->orderBy('periode', 'desc');

        // Appliquer les filtres si disponibles
        if ($request->filled('direction')) {
            $query->where('direction', $request->direction);
        }

        if ($request->filled('start_period')) {
            $query->whereDate('start_date', '>=', $request->start_period . '-01');
        }

        if ($request->filled('end_period')) {
            $query->whereDate('start_date', '<=', $request->end_period . '-31');
        }

        if ($request->filled('operator')) {
            $query->where('carrier_name', $request->operator);
        }

        $results = $query->get(); // ✅ Important

        // Transmettre à la vue
        return view('billing.billing2', compact('results'));
        }
        return view('index');
    }

    public function billing22222222(Request $request)
    {
        ini_set('memory_limit', '512M');

        if (!session('id')) return view('index');

        $direction = $request->input('direction');
        $viewType = $request->input('view_type', 'daily_carrier');

        $start = $request->input('start_period') ? $request->input('start_period') . '-01' : now()->subMonth()->startOfMonth()->toDateString();
        $end = $request->input('end_period') ? Carbon::parse($request->input('end_period'))->endOfMonth()->toDateString() : now()->toDateString();

        $carrier = $request->input('carrier_name');


        //dd($start, $end, $direction, $carrier, $viewType);

        // Construction de la requête
        $query = DB::connection('inter_traffic')->table('BILLING_STAT')
            ->whereBetween('start_date', [$start, $end]);

        if ($direction && in_array($direction, ['Revenue', 'Charge'])) {
            $query->where('direction', $direction);
        }


        if ($carrier) {
            if (is_array($carrier)) {
                $query->whereIn('carrier_name', $carrier);
            } else {
                $query->where('carrier_name', $carrier);
            }
        }

        // Sélection et groupement selon le type de vue
        switch ($viewType) {
            case 'daily_summary':
                $query->selectRaw("
                DATE(start_date) as period,
                direction,
                SUM(CAST(minutes AS DECIMAL(10,2))) as total_minutes,
                SUM(CAST(amount_cfa AS DECIMAL(20,2))) as total_amount
            ")
                    ->groupBy(DB::raw('DATE(start_date)'), 'direction');
                break;

            case 'daily_carrier':
                $query->selectRaw("
                DATE(start_date) as period,
                carrier_name,
                direction,
                SUM(CAST(minutes AS DECIMAL(10,2))) as total_minutes,
                SUM(CAST(amount_cfa AS DECIMAL(20,2))) as total_amount
            ")
                    ->groupBy(DB::raw('DATE(start_date)'), 'carrier_name', 'direction');
                break;

            case 'monthly_summary':
                $query->selectRaw("
                DATE_FORMAT(start_date, '%Y-%m') as period,
                direction,
                SUM(CAST(minutes AS DECIMAL(10,2))) as total_minutes,
                SUM(CAST(amount_cfa AS DECIMAL(20,2))) as total_amount
            ")
                    ->groupBy(DB::raw("DATE_FORMAT(start_date, '%Y-%m')"), 'direction');
                break;

            case 'monthly_carrier':
                $query->selectRaw("
                DATE_FORMAT(start_date, '%Y-%m') as period,
                carrier_name,
                direction,
                SUM(CAST(minutes AS DECIMAL(10,2))) as total_minutes,
                SUM(CAST(amount_cfa AS DECIMAL(20,2))) as total_amount
            ")
                    ->groupBy(DB::raw("DATE_FORMAT(start_date, '%Y-%m')"), 'carrier_name', 'direction');
                break;

            case 'monthly_details':
            default:
                $query->selectRaw("
                DATE(start_date) as period,
                carrier_name,
                direction,
                SUM(CAST(minutes AS DECIMAL(10,2))) as total_minutes,
                SUM(CAST(amount_cfa AS DECIMAL(20,2))) as total_amount
            ")
                    ->groupBy(DB::raw('DATE(start_date)'), 'carrier_name', 'direction');
                break;
        }

        $data = $query->orderBy('period', 'desc')->paginate(100);

        $operators = DB::connection('inter_traffic')->table('BILLING_STAT')
            ->select('carrier_name')
            ->distinct()
            ->orderBy('carrier_name')
            ->pluck('carrier_name');

        return view('billing.billing2', [
            'data' => $data,
            'operators' => $operators,
            'filters' => compact('direction', 'start', 'end', 'carrier', 'viewType')
        ]);
    }





    public function billing2(Request $request)
    {
        ini_set('memory_limit', '512M');
        if (!session('id')) return view('index');

        // Valeur par défaut : daily_carrier si aucun paramètre
        $viewType = $request->has('view_type') ? $request->input('view_type') : 'daily_carrier';

        $direction = $request->input('direction', null);

        // Période par défaut : mois précédent au complet
        $start = $request->input('start_period')
            ? $request->input('start_period') . '-01'
            : now()->subMonth()->startOfMonth()->toDateString();

        $end = $request->input('end_period')
            ? Carbon::parse($request->input('end_period'))->endOfMonth()->toDateString()
            : now()->toDateString();

        $carrier = $request->input('carrier_name');

        // Filtres multi-select
        $origNet = $request->input('orig_net_name');
        $destNet = $request->input('dest_net_name');
        $origCountry = $request->input('orig_country_name');
        $destCountry = $request->input('dest_country_name');

        $query = DB::connection('inter_traffic')->table('BILLING_STAT')
            ->whereBetween('start_date', [$start, $end]);

        if ($direction && in_array($direction, ['Revenue', 'Charge'])) {
            $query->where('direction', $direction);
        }
        if ($carrier) {
            is_array($carrier)
                ? $query->whereIn('carrier_name', $carrier)
                : $query->where('carrier_name', $carrier);
        }
        if ($origNet) {
            is_array($origNet)
                ? $query->whereIn('orig_net_name', $origNet)
                : $query->where('orig_net_name', $origNet);
        }
        if ($destNet) {
            is_array($destNet)
                ? $query->whereIn('dest_net_name', $destNet)
                : $query->where('dest_net_name', $destNet);
        }
        if ($origCountry) {
            is_array($origCountry)
                ? $query->whereIn('orig_country_name', $origCountry)
                : $query->where('orig_country_name', $origCountry);
        }
        if ($destCountry) {
            is_array($destCountry)
                ? $query->whereIn('dest_country_name', $destCountry)
                : $query->where('dest_country_name', $destCountry);
        }

        // Détection des colonnes optionnelles à inclure
        $selectNetNames = '';
        $groupNetNames = [];
        if (request('show_net_name') == '1' || request('orig_net_name') || request('dest_net_name')) {
            $selectNetNames = ",
        orig_net_name,
        dest_net_name";
            $groupNetNames = ['orig_net_name', 'dest_net_name'];
        }

        $selectCountryNames = '';
        $groupCountryNames = [];
        if (request('show_country_name') == '1' || request('orig_country_name') || request('dest_country_name')) {
            $selectCountryNames = ",
        orig_country_name,
        dest_country_name";
            $groupCountryNames = ['orig_country_name', 'dest_country_name'];
        }

        // Sélection et groupement selon le type de vue
        switch ($viewType) {
            case 'daily_summary':
                $query->selectRaw("
            DATE(start_date) as period,
            direction
            $selectNetNames
            $selectCountryNames,
            SUM(CAST(minutes AS DECIMAL(10,2))) as total_minutes,
            SUM(CAST(amount_cfa AS DECIMAL(20,2))) as total_amount
        ")
                    ->groupBy(
                        DB::raw('DATE(start_date)'),
                        'direction',
                        ...$groupNetNames,
                        ...$groupCountryNames
                    );
                break;

            case 'daily_carrier':
                $query->selectRaw("
            DATE(start_date) as period,
            carrier_name,
            direction
            $selectNetNames
            $selectCountryNames,
            SUM(CAST(minutes AS DECIMAL(10,2))) as total_minutes,
            SUM(CAST(amount_cfa AS DECIMAL(20,2))) as total_amount
        ")
                    ->groupBy(
                        DB::raw('DATE(start_date)'),
                        'carrier_name',
                        'direction',
                        ...$groupNetNames,
                        ...$groupCountryNames
                    );
                break;

            case 'monthly_summary':
                $query->selectRaw("
            DATE_FORMAT(start_date, '%Y-%m') as period,
            direction
            $selectNetNames
            $selectCountryNames,
            SUM(CAST(minutes AS DECIMAL(10,2))) as total_minutes,
            SUM(CAST(amount_cfa AS DECIMAL(20,2))) as total_amount
        ")
                    ->groupBy(
                        DB::raw("DATE_FORMAT(start_date, '%Y-%m')"),
                        'direction',
                        ...$groupNetNames,
                        ...$groupCountryNames
                    );
                break;

            case 'monthly_carrier':
                $query->selectRaw("
            DATE_FORMAT(start_date, '%Y-%m') as period,
            carrier_name,
            direction
            $selectNetNames
            $selectCountryNames,
            SUM(CAST(minutes AS DECIMAL(10,2))) as total_minutes,
            SUM(CAST(amount_cfa AS DECIMAL(20,2))) as total_amount
        ")
                    ->groupBy(
                        DB::raw("DATE_FORMAT(start_date, '%Y-%m')"),
                        'carrier_name',
                        'direction',
                        ...$groupNetNames,
                        ...$groupCountryNames
                    );
                break;

            case 'monthly_details':
            default:
                $query->selectRaw("
            DATE(start_date) as period,
            carrier_name,
            direction
            $selectNetNames
            $selectCountryNames,
            SUM(CAST(minutes AS DECIMAL(10,2))) as total_minutes,
            SUM(CAST(amount_cfa AS DECIMAL(20,2))) as total_amount
        ")
                    ->groupBy(
                        DB::raw('DATE(start_date)'),
                        'carrier_name',
                        'direction',
                        ...$groupNetNames,
                        ...$groupCountryNames
                    );
                break;
        }


        $data = $query->orderBy('period', 'desc')->paginate(1000);

        // Pour les filtres dynamiques dans la vue
        $operators = DB::connection('inter_traffic')->table('BILLING_STAT')->select('carrier_name')->distinct()->orderBy('carrier_name')->pluck('carrier_name');
        $origNets = DB::connection('inter_traffic')->table('BILLING_STAT')->select('orig_net_name')->distinct()->orderBy('orig_net_name')->pluck('orig_net_name');
        $destNets = DB::connection('inter_traffic')->table('BILLING_STAT')->select('dest_net_name')->distinct()->orderBy('dest_net_name')->pluck('dest_net_name');
        $origCountries = DB::connection('inter_traffic')->table('BILLING_STAT')->select('orig_country_name')->distinct()->orderBy('orig_country_name')->pluck('orig_country_name');
        $destCountries = DB::connection('inter_traffic')->table('BILLING_STAT')->select('dest_country_name')->distinct()->orderBy('dest_country_name')->pluck('dest_country_name');

        return view('billing.billing2', [
            'data' => $data,
            'operators' => $operators,
            'origNets' => $origNets,
            'destNets' => $destNets,
            'origCountries' => $origCountries,
            'destCountries' => $destCountries,
            'filters' => compact('direction', 'start', 'end', 'carrier', 'viewType', 'origNet', 'destNet', 'origCountry', 'destCountry')
        ]);
    }



    public function billingPivot(Request $request)
    {
        //dd('ok');
        if (session('id') != null) {
        // Filtres
        $viewType = $request->input('view_type', 'day'); // day | month | year
        $month = $request->input('month', now()->format('Y-m'));
        $filter = $request->input('filter', 'revenu');
        $startDate = $request->input('start_date');
        $endDate   = $request->input('end_date');

        // Mapping métriques
        $map = [
            'entrant' => ['col' => 'minutes',    'direction' => 'Revenue', 'label' => 'Volume entrant (minutes)'],
            'sortant' => ['col' => 'minutes',    'direction' => 'Charge',  'label' => 'Volume sortant (minutes)'],
            'revenu'  => ['col' => 'amount_cfa', 'direction' => 'Revenue', 'label' => 'Revenu (CFA)'],
            'charge'  => ['col' => 'amount_cfa', 'direction' => 'Charge',  'label' => 'Charge (CFA)'],
        ];
        $conf = $map[$filter] ?? $map['revenu'];

        // Définition de la période selon viewType
        if ($startDate && $endDate) {
            $start = Carbon::parse($startDate)->startOfDay();
            $end   = Carbon::parse($endDate)->endOfDay();
        } else {
            if ($viewType === 'day') {
                $year = (int) substr($month, 0, 4);
                $monthNum = (int) substr($month, 5, 2);
                $start = Carbon::createFromDate($year, $monthNum, 1)->startOfDay();
                $end   = Carbon::createFromDate($year, $monthNum, 1)->endOfMonth()->endOfDay();
            } elseif ($viewType === 'month') {
                $start = now()->subMonths(11)->startOfMonth();
                $end   = now()->endOfMonth();
            } else { // year
                $start = now()->subYears(4)->startOfYear();
                $end   = now()->endOfYear();
            }
        }

        $sumExpr = $conf['col'] === 'minutes'
            ? "SUM(CAST(minutes AS DECIMAL(20,6)))"
            : "SUM(CAST(amount_cfa AS DECIMAL(20,2)))";

        // Construction de la requête selon le type de vue
        $q = DB::connection('inter_traffic')
            ->table('BILLING_STAT')
            ->whereBetween('start_date', [$start, $end])
            ->where('direction', $conf['direction']);

        // Filtrer par pays si fourni (peut être string ou array)
        $origCountryFilter = $request->input('orig_country_name');
        if ($origCountryFilter) {
            if (is_array($origCountryFilter)) {
                $q->whereIn('orig_country_name', $origCountryFilter);
            } else {
                $q->where('orig_country_name', $origCountryFilter);
            }
        }

        if ($viewType === 'day') {
            $records = $q->select([
                DB::raw('carrier_name AS operator'),
                DB::raw('DATE(start_date) AS day'),
                DB::raw("$sumExpr AS total"),
            ])
                ->groupBy('carrier_name', DB::raw('DATE(start_date)'))
                ->orderBy('carrier_name')
                ->get();

            $days = [];
            $cursor = $start->copy();
            while ($cursor->lte($end)) {
                $days[] = $cursor->toDateString();
                $cursor->addDay();
            }
            $operators = $records->groupBy('operator');
            $totals = [];
            foreach ($days as $d) {
                $totals[$d] = (float) $records->where('day', $d)->sum('total');
            }

            // Récupérer les budgets journaliers
            $monthNum = (int) substr($month, 5, 2);
            $year = (int) substr($month, 0, 4);

            $monthNames = [
                1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril',
                5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août',
                9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre'
            ];

            $monthName = $monthNames[$monthNum] ?? '';
            $budgetData = DB::table('budget_interco_journalier')
                ->where('annee', $year)
                ->where('mois', $monthName)
                ->first();

            $budgetsPerDay = [];
            if ($budgetData) {
                // Utiliser le budget mensuel directement pour tous les jours
                $budgetField = $filter === 'revenu' ? 'revenu_journalier' : ($filter === 'charge' ? 'charge_journaliere' : null);

                if ($budgetField) {
                    $monthlyBudget = $budgetData->$budgetField;
                    foreach ($days as $d) {
                        $budgetsPerDay[$d] = $monthlyBudget;
                    }
                }
            }

            $metricLabel = $conf['label'];
            return view('billing.billingPivot', compact('operators', 'days', 'totals', 'month', 'filter', 'metricLabel', 'startDate', 'endDate', 'viewType', 'budgetsPerDay'));

        } elseif ($viewType === 'month') {
            $records = $q->select([
                DB::raw('carrier_name AS operator'),
                DB::raw('YEAR(start_date) AS year'),
                DB::raw('MONTH(start_date) AS month'),
                DB::raw("$sumExpr AS total"),
            ])
                ->groupBy('carrier_name', DB::raw('YEAR(start_date)'), DB::raw('MONTH(start_date)'))
                ->orderBy('carrier_name')
                ->get();

            $months = [];
            $cursor = $start->copy()->startOfMonth();
            while ($cursor->lte($end)) {
                $months[] = $cursor->format('Y-m');
                $cursor->addMonth();
            }
            $operators = [];
            foreach ($records->groupBy('operator') as $opName => $opRecords) {
                $operators[$opName] = $opRecords;
            }
            $totals = [];
            foreach ($months as $m) {
                $year = (int) substr($m, 0, 4);
                $month_num = (int) substr($m, 5, 2);
                $totals[$m] = (float) $records->where('year', $year)->where('month', $month_num)->sum('total');
            }

            $metricLabel = $conf['label'];
            return view('billing.billingPivotMonthly', compact('operators', 'months', 'totals', 'filter', 'metricLabel', 'startDate', 'endDate', 'viewType'));

        } else { // year
            $records = $q->select([
                DB::raw('carrier_name AS operator'),
                DB::raw('YEAR(start_date) AS year'),
                DB::raw("$sumExpr AS total"),
            ])
                ->groupBy('carrier_name', DB::raw('YEAR(start_date)'))
                ->orderBy('carrier_name')
                ->get();

            $years = [];
            $cursor = $start->copy()->startOfYear();
            while ($cursor->lte($end)) {
                $years[] = $cursor->year;
                $cursor->addYear();
            }
            $years = array_unique($years);
            sort($years);

            $operators = [];
            foreach ($records->groupBy('operator') as $opName => $opRecords) {
                $operators[$opName] = $opRecords;
            }
            $totals = [];
            foreach ($years as $y) {
                $totals[$y] = (float) $records->where('year', $y)->sum('total');
            }

            $metricLabel = $conf['label'];
            return view('billing.billingPivotAnnual', compact('operators', 'years', 'totals', 'filter', 'metricLabel', 'startDate', 'endDate', 'viewType'));
        }
        }
        return view('index');
    }

    public function billingComparisonExport(Request $request)
    {
        $request->merge(['export' => true]);

        return $this->billingComparison($request);
    }

    public function billingComparison(Request $request)
    {
        if (session('id') == null) {
            return redirect()->route('home');
        }

        $exportCsv = $request->boolean('export');

        $defaultMonth = Carbon::now()->subMonth()->format('Y-m');
        $startMonth = $request->input('start_month', $defaultMonth);
        $endMonth = $request->input('end_month', $defaultMonth);
        $selectedOperator = $request->input('operator', '');

        try {
            $start = Carbon::parse($startMonth . '-01')->startOfMonth();
            $end = Carbon::parse($endMonth . '-01')->endOfMonth();
        } catch (\Exception $e) {
            return redirect()->back()->withErrors(['start_month' => 'La période sélectionnée est invalide.'])->withInput();
        }

        if ($start->greaterThan($end)) {
            return redirect()->back()->withErrors(['start_month' => 'La date de début doit être avant la date de fin.'])->withInput();
        }

        $operators = Operator::where('is_delete', 0)
            ->select('id', 'name', 'currency')
            ->orderBy('name')
            ->get();

        $provisionalRows = DB::connection('inter_traffic')
            ->table('BILLING_STAT')
            ->selectRaw('carrier_name as inter_operator, YEAR(start_date) as year, MONTH(start_date) as month, SUM(CAST(minutes AS DECIMAL(20,6))) as provisional_volume, SUM(CAST(amount_cfa AS DECIMAL(20,6))) as provisional_charge')
            ->whereBetween('start_date', [$start->copy()->startOfDay(), $end->copy()->endOfDay()])
            ->where('direction', 'Charge')
            ->groupBy('carrier_name', DB::raw('YEAR(start_date)'), DB::raw('MONTH(start_date)'))
            ->get();

        $operatorWarnings = [];

        $realInvoiceRows = Invoice::where('is_delete', 0)
            ->where('invoice_type', 'real')
            ->where('tgc_invoice', 2)
            ->whereBetween('period', [$start->format('Y-m'), $end->format('Y-m')])
            ->orderByDesc('updated_at')
            ->orderByDesc('id')
            ->get(['id', 'operator_id', 'period', 'call_volume', 'amount', 'updated_at']);

        $operatorsById = $operators->keyBy('id');
        $realByOperatorMonth = [];
        $realChargeByOperatorMonth = [];
        $invoiceWarnings = [];
        $realInvoicesByOperatorMonth = $realInvoiceRows->groupBy(function ($row) {
            return $row->operator_id . '|' . $row->period;
        });

        foreach ($realInvoicesByOperatorMonth as $invoiceRows) {
            $row = $invoiceRows->first();
            $operator = $operatorsById->get($row->operator_id);
            if (!$operator) {
                continue;
            }

            $canonical = $operator->name;
            $monthKey = $row->period;
            $realByOperatorMonth[$canonical][$monthKey] = (float) $row->call_volume;

            $conversionRate = strtoupper($operator->currency) === 'EUR' ? 655.957 : 1;
            $realChargeByOperatorMonth[$canonical][$monthKey] = (float) $row->amount * $conversionRate;

            if ($invoiceRows->count() > 1) {
                $invoiceWarnings[] = 'Plusieurs factures réelles existent pour ' . $canonical . ' en ' . $monthKey
                    . ' (' . $invoiceRows->count() . ' lignes); la facture #' . $row->id
                    . ' (mise à jour le ' . $row->updated_at . ') a été retenue.';
            }
        }

        $provisionalByOperatorMonth = [];
        $provisionalChargeByOperatorMonth = [];
        foreach ($provisionalRows as $row) {
            $canonical = $this->resolveOperatorName($row->inter_operator, $operators, $operatorWarnings);
            $monthKey = $row->year . '-' . str_pad((int) $row->month, 2, '0', STR_PAD_LEFT);
            $provisionalByOperatorMonth[$canonical][$monthKey] = (float) $row->provisional_volume;
            $provisionalChargeByOperatorMonth[$canonical][$monthKey] =
                ($provisionalChargeByOperatorMonth[$canonical][$monthKey] ?? 0) + (float) $row->provisional_charge;
        }

        $comparison = [];
        foreach ($operators as $operator) {
            $canonical = $operator->name;

            if ($selectedOperator && $selectedOperator !== $canonical) {
                continue;
            }

            $cursor = $start->copy();

            while ($cursor->lte($end)) {
                $monthKey = $cursor->format('Y-m');
                $provisionalVolume = (float) ($provisionalByOperatorMonth[$canonical][$monthKey] ?? 0);
                $realVolume = (float) ($realByOperatorMonth[$canonical][$monthKey] ?? 0);
                $ecart = $realVolume - $provisionalVolume;
                $ecartPct = $provisionalVolume > 0 ? (($ecart / $provisionalVolume) * 100) : null;

                $provisionalCharge = (float) ($provisionalChargeByOperatorMonth[$canonical][$monthKey] ?? 0);
                $realCharge = (float) ($realChargeByOperatorMonth[$canonical][$monthKey] ?? 0);
                $chargeEcart = $realCharge - $provisionalCharge;
                $chargeEcartPct = $provisionalCharge > 0 ? (($chargeEcart / $provisionalCharge) * 100) : null;

                if ($provisionalVolume == 0.0 && $realVolume == 0.0) {
                    $deviationLevel = 'none';
                    $ecartPctLabel = '-';
                } elseif ($provisionalVolume == 0.0 && $realVolume > 0) {
                    $deviationLevel = 'bad';
                    $ecartPctLabel = 'Pas de valeur';
                } else {
                    $deviationLevel = $ecartPct < 0 ? 'good' : ($ecartPct > 2 ? 'bad' : 'none');
                    $ecartPctLabel = number_format($ecartPct, 2, ',', ' ') . ' %';
                }

                if ($provisionalCharge == 0.0 && $realCharge == 0.0) {
                    $chargeDeviationLevel = 'none';
                    $chargeEcartPctLabel = '-';
                } elseif ($provisionalCharge == 0.0 && $realCharge > 0) {
                    $chargeDeviationLevel = 'bad';
                    $chargeEcartPctLabel = 'Pas de valeur';
                } else {
                    $chargeDeviationLevel = $chargeEcartPct < 0 ? 'good' : ($chargeEcartPct > 2 ? 'bad' : 'none');
                    $chargeEcartPctLabel = number_format($chargeEcartPct, 2, ',', ' ') . ' %';
                }

                $comparison[] = [
                    'operator' => $canonical,
                    'month' => $monthKey,
                    'provisional' => (float) $provisionalVolume,
                    'real' => (float) $realVolume,
                    'ecart' => (float) $ecart,
                    'ecart_pct' => $ecartPct,
                    'ecart_pct_label' => $ecartPctLabel,
                    'deviation_level' => $deviationLevel,
                    'provisional_charge' => $provisionalCharge,
                    'real_charge' => $realCharge,
                    'charge_ecart' => $chargeEcart,
                    'charge_ecart_pct' => $chargeEcartPct,
                    'charge_ecart_pct_label' => $chargeEcartPctLabel,
                    'charge_deviation_level' => $chargeDeviationLevel,
                ];

                $cursor->addMonth();
            }
        }

        usort($comparison, function ($a, $b) {
            $operatorCompare = strcmp($a['operator'], $b['operator']);
            return $operatorCompare !== 0 ? $operatorCompare : strcmp($a['month'], $b['month']);
        });

        $operatorsList = $operators->pluck('name')->sort()->values()->all();

        if ($exportCsv) {
            return $this->downloadBillingComparisonCsv($comparison, $startMonth, $endMonth, $selectedOperator);
        }

        return view('billing.billingComparison', compact(
            'comparison',
            'operatorsList',
            'startMonth',
            'endMonth',
            'selectedOperator',
            'operatorWarnings',
            'invoiceWarnings'
        ));
    }

    protected function downloadBillingComparisonCsv($comparison, $startMonth, $endMonth, $selectedOperator)
    {
        $filename = 'comparaison_mesures_' . preg_replace('/[^0-9A-Za-z_-]+/', '_', $startMonth . '_' . $endMonth) . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
        ];

        $callback = function () use ($comparison, $selectedOperator) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF) . chr(0xBB) . chr(0xBF));
            fputcsv($handle, [
                'Opérateur', 'Période de facturation', 'Volume partenaire (min)', 'Volume YAS (min)', 'Écart volume (min)', 'Écart volume %',
                'Charge partenaire (XOF)', 'Charge YAS (XOF)', 'Écart charge (XOF)', 'Écart charge %',
            ]);

            foreach ($comparison as $row) {
                fputcsv($handle, [
                    $row['operator'],
                    $row['month'],
                    number_format((float) $row['real'], 2, ',', ' '),
                    number_format((float) $row['provisional'], 2, ',', ' '),
                    number_format((float) $row['ecart'], 2, ',', ' '),
                    $row['ecart_pct_label'] ?? 'N/A',
                    number_format((float) $row['real_charge'], 2, ',', ' '),
                    number_format((float) $row['provisional_charge'], 2, ',', ' '),
                    number_format((float) $row['charge_ecart'], 2, ',', ' '),
                    $row['charge_ecart_pct_label'] ?? 'N/A',
                ]);
            }

            fclose($handle);
        };

        return response()->streamDownload($callback, $filename, $headers);
    }

    protected function resolveOperatorName($value, $operators, array &$warnings = [])
    {
        if (empty($value)) {
            $warnings[] = 'Opérateur vide détecté.';
            return 'Inconnu';
        }

        $input = $this->normalizeOperatorName($value);
        $rawValue = trim((string) $value);

        if ($input === '') {
            $warnings[] = 'Opérateur invalide à normaliser : ' . $rawValue;
            return 'Inconnu';
        }

        foreach ($operators as $operator) {
            if ($this->normalizeOperatorName($operator->name) === $input) {
                return $operator->name;
            }
        }

        $matches = [];

        foreach ($operators as $operator) {
            $name = $this->normalizeOperatorName($operator->name);
            if ($name === '') {
                continue;
            }

            if (str_contains($name, $input) || str_contains($input, $name)) {
                $matches[] = $operator->name;
            }
        }

        if (count($matches) === 1) {
            return $matches[0];
        }

        if (count($matches) > 1) {
            $uniqueMatches = array_values(array_unique($matches));
            $warnings[] = 'Opérateur provisoire ambigu : ' . $rawValue . ' → ' . implode(', ', $uniqueMatches);
            \Log::warning('Operator match ambiguous for provisional billing row: ' . $rawValue . ' -> ' . implode(', ', $uniqueMatches));
            return $rawValue;
        }

        $warnings[] = 'Aucun opérateur ne correspond à : ' . $rawValue;
        \Log::warning('Operator match unresolved for provisional billing row: ' . $rawValue);

        return trim((string) $value);
    }

    protected function normalizeOperatorName($value)
    {
        if (!is_string($value) || trim($value) === '') {
            return '';
        }

        $normalized = mb_strtolower($value, 'UTF-8');
        $normalized = str_replace(['&', '/', '-', '.', '_', '(', ')', ',', ';', ':'], ' ', $normalized);
        $normalized = preg_replace('/[\x00-\x1F\x7F]/u', '', $normalized);
        $normalized = preg_replace('/[^a-z0-9]+/u', '', $normalized);

        return trim($normalized);
    }

    public function billingPivotNetCarrier(Request $request)
    {
        //dd('ok');
        if (session('id') != null) {
        // Filtres
        $viewType = $request->input('view_type', 'day'); // day | month | year
        $month = $request->input('month', now()->format('Y-m'));
        $filter = $request->input('filter', 'revenu');
        $startDate = $request->input('start_date');
        $endDate   = $request->input('end_date');
        $networkName = $request->input('network_name'); // Nouveau filtre réseau

        // Mapping métriques (same as billingPivot)
        $map = [
            'entrant' => ['col' => 'minutes',    'direction' => 'Revenue', 'label' => 'Volume entrant (minutes)'],
            'sortant' => ['col' => 'minutes',    'direction' => 'Charge',  'label' => 'Volume sortant (minutes)'],
            'revenu'  => ['col' => 'amount_cfa', 'direction' => 'Revenue', 'label' => 'Revenu (CFA)'],
            'charge'  => ['col' => 'amount_cfa', 'direction' => 'Charge',  'label' => 'Charge (CFA)'],
        ];
        $conf = $map[$filter] ?? $map['revenu'];

        // Définition de la période selon viewType
        if ($startDate && $endDate) {
            $start = Carbon::parse($startDate)->startOfDay();
            $end   = Carbon::parse($endDate)->endOfDay();
        } else {
            if ($viewType === 'day') {
                $year = (int) substr($month, 0, 4);
                $monthNum = (int) substr($month, 5, 2);
                $start = Carbon::createFromDate($year, $monthNum, 1)->startOfDay();
                $end   = Carbon::createFromDate($year, $monthNum, 1)->endOfMonth()->endOfDay();
            } elseif ($viewType === 'month') {
                $start = now()->subMonths(11)->startOfMonth();
                $end   = now()->endOfMonth();
            } else { // year
                $start = now()->subYears(4)->startOfYear();
                $end   = now()->endOfYear();
            }
        }

        $sumExpr = $conf['col'] === 'minutes'
            ? "SUM(CAST(minutes AS DECIMAL(20,6)))"
            : "SUM(CAST(amount_cfa AS DECIMAL(20,2)))";

        // Construction de la requête selon le type de vue
        $q = DB::connection('inter_traffic')
            ->table('BILLING_STAT')
            ->whereBetween('start_date', [$start, $end])
            ->where('direction', $conf['direction']);
        // Filtrer sur le bon champ réseau selon le sens du trafic
        if ($networkName) {
            $networkColumn = $conf['direction'] === 'Charge' ? 'dest_net_name' : 'orig_net_name';
            $q->where($networkColumn, 'like', "%" . $networkName . "%");
        }

        // Filtrer par opérateur si fourni (peut être string ou array)
        $carrierFilter = $request->input('carrier_name');
        if ($carrierFilter) {
            if (is_array($carrierFilter)) {
                $q->whereIn('carrier_name', $carrierFilter);
            } else {
                $q->where('carrier_name', $carrierFilter);
            }
        }

        // Filtrer par pays si fourni (peut être string ou array)
        $origCountryFilter = $request->input('orig_country_name');
        if ($origCountryFilter) {
            if (is_array($origCountryFilter)) {
                $q->whereIn('orig_country_name', $origCountryFilter);
            } else {
                $q->where('orig_country_name', $origCountryFilter);
            }
        }

        if ($viewType === 'day') {
            // CORRECTION: Inclure direction dans SELECT/GROUP BY et retourner le bon network name
            $netNameCol = $conf['direction'] === 'Charge' ? 'dest_net_name' : 'orig_net_name';

            $records = $q->select([
                DB::raw('direction'),
                DB::raw("$netNameCol AS network_name"),
                DB::raw('DATE(start_date) AS period'),
                DB::raw("$sumExpr AS value"),
            ])
                ->groupBy('direction', 'network_name', DB::raw('DATE(start_date)'))
                ->orderBy('network_name')
                ->get();

            $days = [];
            $cursor = $start->copy();
            while ($cursor->lte($end)) {
                $days[] = $cursor->toDateString();
                $cursor->addDay();
            }
            // CORRECTION: Grouper par la bonne colonne
            $networks = $records->groupBy('network_name');
            $totals = [];
            foreach ($days as $d) {
                // CORRECTION: Utiliser 'period' et 'value' (pas 'day' et 'total')
                $totals[$d] = (float) $records->where('period', $d)->sum('value');
            }

            $allCarriers = DB::connection('inter_traffic')->table('BILLING_STAT')->select('carrier_name')->distinct()->orderBy('carrier_name')->pluck('carrier_name');
            $metricLabel = $conf['label'];
            return view('billing.billingPivotNetCarrier', compact('records', 'networks', 'days', 'totals', 'month', 'filter', 'metricLabel', 'startDate', 'endDate', 'viewType', 'allCarriers', 'networkName'));

        } elseif ($viewType === 'month') {
            // CORRECTION: Inclure direction dans SELECT/GROUP BY et retourner le bon network name
            $netNameCol = $conf['direction'] === 'Charge' ? 'dest_net_name' : 'orig_net_name';

            $records = $q->select([
                DB::raw('direction'),
                DB::raw("$netNameCol AS network_name"),
                DB::raw('YEAR(start_date) AS year'),
                DB::raw('MONTH(start_date) AS month'),
                DB::raw("$sumExpr AS value"),
            ])
                ->groupBy('direction', 'network_name', DB::raw('YEAR(start_date)'), DB::raw('MONTH(start_date)'))
                ->orderBy('network_name')
                ->get();

            $months = [];
            $cursor = $start->copy()->startOfMonth();
            while ($cursor->lte($end)) {
                $months[] = $cursor->format('Y-m');
                $cursor->addMonth();
            }
            // CORRECTION: Grouper par la bonne colonne
            $networks = [];
            foreach ($records->groupBy('network_name') as $netName => $netRecords) {
                $networks[$netName] = $netRecords;
            }
            $totals = [];
            foreach ($months as $m) {
                $year = (int) substr($m, 0, 4);
                $month_num = (int) substr($m, 5, 2);
                // CORRECTION: Utiliser 'value' (pas 'total')
                $totals[$m] = (float) $records->where('year', $year)->where('month', $month_num)->sum('value');
            }

            $allCarriers = DB::connection('inter_traffic')->table('BILLING_STAT')->select('carrier_name')->distinct()->orderBy('carrier_name')->pluck('carrier_name');
            $metricLabel = $conf['label'];
            return view('billing.billingPivotNetCarrierMonthly', compact('records', 'networks', 'months', 'totals', 'filter', 'metricLabel', 'startDate', 'endDate', 'viewType', 'allCarriers', 'networkName'));

        } else { // year
            // CORRECTION: Inclure direction dans SELECT/GROUP BY et retourner le bon network name
            $netNameCol = $conf['direction'] === 'Charge' ? 'dest_net_name' : 'orig_net_name';

            $records = $q->select([
                DB::raw('direction'),
                DB::raw("$netNameCol AS network_name"),
                DB::raw('YEAR(start_date) AS year'),
                DB::raw("$sumExpr AS value"),
            ])
                ->groupBy('direction', 'network_name', DB::raw('YEAR(start_date)'))
                ->orderBy('network_name')
                ->get();

            $years = [];
            $cursor = $start->copy()->startOfYear();
            while ($cursor->lte($end)) {
                $years[] = $cursor->year;
                $cursor->addYear();
            }
            $years = array_unique($years);
            sort($years);

            // CORRECTION: Grouper par la bonne colonne
            $networks = [];
            foreach ($records->groupBy('network_name') as $netName => $netRecords) {
                $networks[$netName] = $netRecords;
            }
            $totals = [];
            foreach ($years as $y) {
                // CORRECTION: Utiliser 'value' (pas 'total')
                $totals[$y] = (float) $records->where('year', $y)->sum('value');
            }

            $allCarriers = DB::connection('inter_traffic')->table('BILLING_STAT')->select('carrier_name')->distinct()->orderBy('carrier_name')->pluck('carrier_name');
            $metricLabel = $conf['label'];
            return view('billing.billingPivotNetCarrierAnnual', compact('records', 'networks', 'years', 'totals', 'filter', 'metricLabel', 'startDate', 'endDate', 'viewType', 'allCarriers', 'networkName'));
        }
        }
        return view('index');
    }

    public function billingPivotCountryCarrier(Request $request)
    {
        //dd('ok');
        if (session('id') != null) {
        // Filtres
        $viewType = $request->input('view_type', 'day'); // day | month | year
        $month = $request->input('month', now()->format('Y-m'));
        $filter = $request->input('filter', 'revenu');
        $startDate = $request->input('start_date');
        $endDate   = $request->input('end_date');
        $carrierName = $request->input('carrier_name', ''); // Filtre opérateur
        $origCountry = $request->input('orig_country_name');

        // Mapping métriques (same as billingPivot)
        $map = [
            'entrant' => ['col' => 'minutes',    'direction' => 'Revenue', 'label' => 'Volume entrant (minutes)'],
            'sortant' => ['col' => 'minutes',    'direction' => 'Charge',  'label' => 'Volume sortant (minutes)'],
            'revenu'  => ['col' => 'amount_cfa', 'direction' => 'Revenue', 'label' => 'Revenu (CFA)'],
            'charge'  => ['col' => 'amount_cfa', 'direction' => 'Charge',  'label' => 'Charge (CFA)'],
        ];
        $conf = $map[$filter] ?? $map['revenu'];

        // Définition de la période selon viewType
        if ($startDate && $endDate) {
            $start = Carbon::parse($startDate)->startOfDay();
            $end   = Carbon::parse($endDate)->endOfDay();
        } else {
            if ($viewType === 'day') {
                $year = (int) substr($month, 0, 4);
                $monthNum = (int) substr($month, 5, 2);
                $start = Carbon::createFromDate($year, $monthNum, 1)->startOfDay();
                $end   = Carbon::createFromDate($year, $monthNum, 1)->endOfMonth()->endOfDay();
            } elseif ($viewType === 'month') {
                $start = now()->subMonths(11)->startOfMonth();
                $end   = now()->endOfMonth();
            } else { // year
                $start = now()->subYears(4)->startOfYear();
                $end   = now()->endOfYear();
            }
        }

        $sumExpr = $conf['col'] === 'minutes'
            ? "SUM(CAST(minutes AS DECIMAL(20,6)))"
            : "SUM(CAST(amount_cfa AS DECIMAL(20,2)))";

        // Construction de la requête selon le type de vue
        $q = DB::connection('inter_traffic')
            ->table('BILLING_STAT')
            ->whereBetween('start_date', [$start, $end])
            ->where('direction', $conf['direction']);

        // Ajouter le filtre par carrier_name si sélectionné
        if (!empty($carrierName)) {
            $q->where('carrier_name', $carrierName);
        }

        // Ajouter le filtre par pays origine si fourni (string ou array)
        if ($origCountry) {
            if (is_array($origCountry)) {
                $q->whereIn('orig_country_name', $origCountry);
            } else {
                $q->where('orig_country_name', $origCountry);
            }
        }

        if ($viewType === 'day') {
            $records = $q->select([
                DB::raw('orig_country_name AS country'),
                DB::raw('carrier_name'),
                DB::raw('DATE(start_date) AS period'),
                DB::raw("$sumExpr AS value"),
            ])
                ->groupBy('orig_country_name', 'carrier_name', DB::raw('DATE(start_date)'))
                ->orderBy('orig_country_name')
                ->get();

            $days = [];
            $cursor = $start->copy();
            while ($cursor->lte($end)) {
                $days[] = $cursor->toDateString();
                $cursor->addDay();
            }
            $countries = $records->groupBy('country');
            $totals = [];
            foreach ($days as $d) {
                $totals[$d] = (float) $records->where('period', $d)->sum('value');
            }

            $allCarriers = DB::connection('inter_traffic')->table('BILLING_STAT')->select('carrier_name')->distinct()->orderBy('carrier_name')->pluck('carrier_name');
            $metricLabel = $conf['label'];
            return view('billing.billingPivotCountryCarrier', compact('records', 'countries', 'days', 'totals', 'month', 'filter', 'metricLabel', 'startDate', 'endDate', 'viewType', 'allCarriers', 'carrierName', 'origCountry'));

        } elseif ($viewType === 'month') {
            $records = $q->select([
                DB::raw('orig_country_name AS country'),
                DB::raw('YEAR(start_date) AS year'),
                DB::raw('MONTH(start_date) AS month'),
                DB::raw("$sumExpr AS value"),
            ])
                ->groupBy('orig_country_name', DB::raw('YEAR(start_date)'), DB::raw('MONTH(start_date)'))
                ->orderBy('orig_country_name')
                ->get();

            $months = [];
            $cursor = $start->copy()->startOfMonth();
            while ($cursor->lte($end)) {
                $months[] = $cursor->format('Y-m');
                $cursor->addMonth();
            }
            $countries = [];
            foreach ($records->groupBy('country') as $countryName => $countryRecords) {
                $countries[$countryName] = $countryRecords;
            }
            $totals = [];
            foreach ($months as $m) {
                $year = (int) substr($m, 0, 4);
                $month_num = (int) substr($m, 5, 2);
                $totals[$m] = (float) $records->where('year', $year)->where('month', $month_num)->sum('value');
            }

            $allCarriers = DB::connection('inter_traffic')->table('BILLING_STAT')->select('carrier_name')->distinct()->orderBy('carrier_name')->pluck('carrier_name');
            $metricLabel = $conf['label'];
            return view('billing.billingPivotCountryCarrierMonthly', compact('records', 'countries', 'months', 'totals', 'filter', 'metricLabel', 'startDate', 'endDate', 'viewType', 'allCarriers', 'carrierName', 'origCountry'));

        } else { // year
            $records = $q->select([
                DB::raw('orig_country_name AS country'),
                DB::raw('YEAR(start_date) AS year'),
                DB::raw("$sumExpr AS value"),
            ])
                ->groupBy('orig_country_name', DB::raw('YEAR(start_date)'))
                ->orderBy('orig_country_name')
                ->get();

            $years = [];
            $cursor = $start->copy()->startOfYear();
            while ($cursor->lte($end)) {
                $years[] = $cursor->year;
                $cursor->addYear();
            }
            $years = array_unique($years);
            sort($years);

            $countries = [];
            foreach ($records->groupBy('country') as $countryName => $countryRecords) {
                $countries[$countryName] = $countryRecords;
            }
            $totals = [];
            foreach ($years as $y) {
                $totals[$y] = (float) $records->where('year', $y)->sum('value');
            }

            $allCarriers = DB::connection('inter_traffic')->table('BILLING_STAT')->select('carrier_name')->distinct()->orderBy('carrier_name')->pluck('carrier_name');
            $metricLabel = $conf['label'];
            return view('billing.billingPivotCountryCarrierAnnual', compact('records', 'countries', 'years', 'totals', 'filter', 'metricLabel', 'startDate', 'endDate', 'viewType', 'allCarriers', 'carrierName', 'origCountry'));
        }
        }
        return view('index');
    }

    private function selectValueExpression($filter)
    {
        if (in_array($filter, ['entrant', 'sortant'])) {
            return "SUM(minutes)";
        }

        if (in_array($filter, ['revenu', 'charge'])) {
            return "SUM(amount_cfa)";
        }

        return "SUM(minutes)";
    }



    public function billingKp(Request $request)
    {
        ini_set('memory_limit', '512M');
        if (!session('id')) return view('index');

        // Période par défaut : mois courant
        $start = $request->input('start_date')
            ? Carbon::parse($request->input('start_date'))->toDateString()
            : now()->startOfMonth()->toDateString();

        $end = $request->input('end_date')
            ? Carbon::parse($request->input('end_date'))->toDateString()
            : now()->toDateString();

        // Filtres optionnels
        $direction = $request->input('direction'); // Revenue ou Charge
        $carrier = $request->input('carrier_name');

        // Requête principale : récupérer données de facturation
        $query = DB::connection('inter_traffic')
            ->table('BILLING_STAT')
            ->whereBetween('start_date', [$start, $end]);

        if ($direction && in_array($direction, ['revenue', 'charge'])) {
            $query->where('direction', $direction);
        }

        if ($carrier) {
            $query->where('carrier_name', $carrier);
        }

        // Récupérer tous les enregistrements pour calculs agrégés
        $allData = $query->get();

        // Calcul des KPIs par jour et direction
        $dailyKpis = DB::connection('inter_traffic')
            ->table('BILLING_STAT')
            ->select([
                DB::raw('DATE(start_date) as day'),
                'direction',
                DB::raw('SUM(CAST(minutes AS DECIMAL(20,6))) as total_minutes'),
                DB::raw('SUM(CAST(amount_cfa AS DECIMAL(20,2))) as total_amount'),
                DB::raw('COUNT(DISTINCT carrier_name) as carrier_count'),
            ])
            ->whereBetween('start_date', [$start, $end]);

        if ($direction && in_array($direction, ['revenue', 'charge'])) {
            $dailyKpis->where('direction', $direction);
        }

        if ($carrier) {
            $dailyKpis->where('carrier_name', $carrier);
        }

        $dailyKpis = $dailyKpis
            ->groupBy(DB::raw('DATE(start_date)'), 'direction')
            ->orderBy('day', 'desc')
            ->get();

        // Calcul des KPIs globaux
        $globalKpis = [
            'total_minutes' => (float) ($allData->sum('minutes') ?? 0),
            'total_amount' => (float) ($allData->sum('amount_cfa') ?? 0),
            'avg_minutes' => $allData->count() > 0 ? (float) ($allData->sum('minutes') / $allData->count()) : 0,
            'avg_amount' => $allData->count() > 0 ? (float) ($allData->sum('amount_cfa') / $allData->count()) : 0,
            'record_count' => $allData->count(),
            'unique_carriers' => $allData->unique('carrier_name')->count(),
        ];

        // KPIs par opérateur
        $carrierKpis = DB::connection('inter_traffic')
            ->table('BILLING_STAT')
            ->select([
                'carrier_name',
                'direction',
                DB::raw('SUM(CAST(minutes AS DECIMAL(20,6))) as total_minutes'),
                DB::raw('SUM(CAST(amount_cfa AS DECIMAL(20,2))) as total_amount'),
                DB::raw('COUNT(*) as record_count'),
            ])
            ->whereBetween('start_date', [$start, $end]);

        if ($direction && in_array($direction, ['revenue', 'charge'])) {
            $carrierKpis->where('direction', $direction);
        }

        if ($carrier) {
            $carrierKpis->where('carrier_name', $carrier);
        }

        $carrierKpis = $carrierKpis
            ->groupBy('carrier_name', 'direction')
            ->orderBy('total_amount', 'desc')
            ->get();

        // Liste des opérateurs disponibles
        $allCarriers = DB::connection('inter_traffic')
            ->table('BILLING_STAT')
            ->distinct()
            ->orderBy('carrier_name')
            ->pluck('carrier_name');

        return view('billing.billingKp', [
            'dailyKpis'   => $dailyKpis,
            'globalKpis'  => $globalKpis,
            'carrierKpis' => $carrierKpis,
            'allCarriers' => $allCarriers,
            'start'       => $start,
            'end'         => $end,
            'direction'   => $direction,
            'carrier'     => $carrier,
        ]);
    }

    public function networkKpi(Request $request)
    {
        ini_set('memory_limit', '512M');
        if (!session('id')) return view('index');

        // Période par défaut : semaine précédente
        $start = $request->input('start_period')
            ? Carbon::parse($request->input('start_period'))->toDateString()
            : now()->subWeek()->startOfWeek()->toDateString();

        $end = $request->input('end_period')
            ? Carbon::parse($request->input('end_period'))->toDateString()
            : now()->subWeek()->endOfWeek()->toDateString();

        // Requête brute avec variables
        $sql = "
        select call_type,
               CONCAT(MIN(event_date), ' - ', MAX(event_date)) AS dates_range,
               CONCAT(YEAR(event_date), '-W', LPAD(WEEK(event_date, 3), 2, '0')) AS call_week,
               orig_net_name as net_name,
               partner_name,
               sum(attempt) attempt,
               CONCAT(round((sum(completed) / sum(attempt))*100,2),'%') NER,
               CONCAT(round((sum(answered) / sum(attempt))*100,2),'%') ASR,
               if(sum(minutes)=0,0,round((sum(minutes)*60) / sum(answered))) ACD_SEC
        from COMPLETION_STAT
        where event_date between :start1 and :end1
          and partner_name not like 'Not Available'
          and orig_net_name not like 'Not Available'
          and call_type like 'incoming'
        group by call_type, call_week, partner_name, orig_net_name

        union all

        select call_type,
               CONCAT(MIN(event_date), ' - ', MAX(event_date)) AS dates_range,
               CONCAT(YEAR(event_date), '-W', LPAD(WEEK(event_date, 3), 2, '0')) AS call_week,
               dest_net_name as net_name,
               partner_name,
               sum(attempt) attempt,
               CONCAT(round((sum(completed) / sum(attempt))*100,2),'%') NER,
               CONCAT(round((sum(answered) / sum(attempt))*100,2),'%') ASR,
               if(sum(minutes)=0,0,round((sum(minutes)*60) / sum(answered))) ACD_SEC
        from COMPLETION_STAT
        where event_date between :start2 and :end2
          and partner_name not like 'Not Available'
          and dest_net_name not like 'Not Available'
          and call_type like 'outgoing'
        group by call_type, call_week, partner_name, dest_net_name
        order by call_week desc
";

        $data = DB::connection('inter_traffic')->select($sql, [
            'start1' => $start,
            'end1'   => $end,
            'start2' => $start,
            'end2'   => $end,
        ]);

        return view('billing.kpi', [
            'data' => $data,
            'filters' => compact('start', 'end')
        ]);
    }



    public function complation(Request $request)
    {
        //dd('ok');
        if (session('id') != null) {
        $startDate = $request->input('start_date');
        $endDate   = $request->input('end_date');
        $callType  = $request->input('call_type'); // ✅ Nouveau filtre

        $query = DB::connection('inter_traffic')
            ->table('COMPLETION_STAT');

        // ✅ Si pas de filtre date => dernier jour seulement
        if (!$startDate && !$endDate) {
            $lastDate = DB::connection('inter_traffic')
                ->table('COMPLETION_STAT')
                ->max('event_date');

            $query->whereDate('event_date', $lastDate);
            $startDate = $lastDate;
            $endDate   = $lastDate;
        } else {
            if ($startDate) {
                $query->whereDate('event_date', '>=', $startDate);
            }
            if ($endDate) {
                $query->whereDate('event_date', '<=', $endDate);
            }
        }

        // ✅ Nouveau filtre call_type
        if ($callType) {
            $query->where('call_type', $callType);
        }

        $stats = $query->orderBy('event_date', 'desc')->get();

        return view('billing.complation', [
            'stats'      => $stats,
            'startDate'  => $startDate,
            'endDate'    => $endDate,
            'callType'   => $callType,
        ]);
        }
        return view('index');
    }

    // KPI Partner (improved: follow index() pattern)

public function kpip_old(Request $request)
{
    /* ===============================
       PARAMÈTRES
    =============================== */
    $view      = $request->get('view', 'day');      // day | month
    $direction = $request->get('direction', 'IN');  // IN | OUT

    /* ===============================
       GESTION DES DATES (SAFE)
    =============================== */
    try {
        $start = $request->filled('start_date')
            ? Carbon::parse($request->get('start_date'))->startOfDay()
            : now()->startOfMonth()->startOfDay();

        $end = $request->filled('end_date')
            ? Carbon::parse($request->get('end_date'))->endOfDay()
            : now()->endOfMonth()->endOfDay();
    } catch (\Exception $e) {
        $start = now()->startOfMonth()->startOfDay();
        $end   = now()->endOfMonth()->endOfDay();
    }

    // Sécurité si dates inversées
    if ($start->gt($end)) {
        [$start, $end] = [$end, $start];
    }

    // Strings pour SQL
    $startStr = $start->toDateString();
    $endStr   = $end->toDateString();

    /* ===============================
       SQL PERIOD (FIX CRITIQUE)
    =============================== */
    if ($view === 'month') {
        $periodSql = "SUBSTR(event_date,1,7)";
    } else {
        // 🔴 FIX PRINCIPAL : PAS event_date !
        $periodSql = "DATE(event_date)";
    }

    /* ===============================
       REQUÊTE KPI
    =============================== */
    $sql = "
        SELECT
            call_type AS CALL_DIRECTION,
            {$periodSql} AS PERIOD,
            partner_name AS PARTNER_NAME,
            SUM(attempt) AS ATTEMPTS,
            ROUND((SUM(completed) / NULLIF(SUM(attempt),0)) * 100, 2) AS NER,
            ROUND((SUM(answered) / NULLIF(SUM(attempt),0)) * 100, 2) AS ASR,
            IF(
                SUM(minutes)=0,
                0,
                ROUND((SUM(minutes)*60) / NULLIF(SUM(answered),0), 0)
            ) AS ACD_SEC
        FROM COMPLETION_STAT
        WHERE event_date >= :start
          AND event_date < DATE_ADD(:end, INTERVAL 1 DAY)
          AND partner_name <> 'Not Available'
          AND call_type = :direction
        GROUP BY CALL_DIRECTION, PERIOD, PARTNER_NAME
        ORDER BY CALL_DIRECTION, PERIOD, PARTNER_NAME
    ";

    $data = collect(DB::connection('inter_traffic')->select($sql, [
        'start'     => $startStr,
        'end'       => $endStr,
        'direction' => $direction,
    ]));

   // dd($data);
    /* ===============================
       STRUCTURE POUR LE PIVOT
    =============================== */
    $periods = $data->pluck('PERIOD')->unique()->sort()->values();
    $partners = $data->groupBy('PARTNER_NAME');

    /* ===============================
       RENDER
    =============================== */
    return view('kpi', [
        'partners'  => $partners,
        'periods'   => $periods,
        'view'      => $view,
        'direction' => $direction,
        'start'     => $startStr,
        'end'       => $endStr,
    ]);
}



public function kpip_old2(Request $request)
{
    /* ===============================
       PARAMÈTRES
    =============================== */
    $view = $request->get('view', 'day');          // day | month
    $directionUi = $request->get('direction', 'IN'); // IN | OUT

    // Mapping UI -> DB
    $directionMap = [
        'IN'  => 'Incoming',
        'OUT' => 'Outgoing',
    ];

    $directionDb = $directionMap[$directionUi] ?? 'Incoming';

    /* ===============================
       DATES
    =============================== */
    try {
        $start = $request->filled('start_date')
            ? Carbon::parse($request->get('start_date'))->toDateString()
            : now()->startOfMonth()->toDateString();

        $end = $request->filled('end_date')
            ? Carbon::parse($request->get('end_date'))->toDateString()
            : now()->endOfMonth()->toDateString();
    } catch (\Exception $e) {
        $start = now()->startOfMonth()->toDateString();
        $end   = now()->endOfMonth()->toDateString();
    }

    /* ===============================
       SQL SELON LA VUE
    =============================== */
    if ($view === 'month') {

        // MONTHLY
        $sql = "
            SELECT
                call_type AS CALL_DIRECTION,
                SUBSTR(event_date,1,7) AS PERIOD,
                partner_name AS PARTNER_NAME,
                SUM(attempt) AS ATTEMPTS,
                ROUND((SUM(completed) / NULLIF(SUM(attempt),0)) * 100, 2) AS NER,
                ROUND((SUM(answered) / NULLIF(SUM(attempt),0)) * 100, 2) AS ASR,
                IF(
                    SUM(minutes)=0,
                    0,
                    ROUND((SUM(minutes)*60) / NULLIF(SUM(answered),0))
                ) AS ACD_SEC
            FROM COMPLETION_STAT
            WHERE event_date BETWEEN :start AND :end
              AND partner_name NOT LIKE 'Not Available'
              AND call_type = :direction
            GROUP BY CALL_DIRECTION, PERIOD, PARTNER_NAME
            ORDER BY PERIOD, PARTNER_NAME
        ";

    } else {

        // DAILY
        $sql = "
            SELECT
                call_type AS CALL_DIRECTION,
                event_date AS PERIOD,
                partner_name AS PARTNER_NAME,
                SUM(attempt) AS ATTEMPTS,
                ROUND((SUM(completed) / NULLIF(SUM(attempt),0)) * 100, 2) AS NER,
                ROUND((SUM(answered) / NULLIF(SUM(attempt),0)) * 100, 2) AS ASR,
                IF(
                    SUM(minutes)=0,
                    0,
                    ROUND((SUM(minutes)*60) / NULLIF(SUM(answered),0))
                ) AS ACD_SEC
            FROM COMPLETION_STAT
            WHERE event_date BETWEEN :start AND :end
              AND partner_name NOT LIKE 'Not Available'
              AND call_type = :direction
            GROUP BY CALL_DIRECTION, PERIOD, PARTNER_NAME
            ORDER BY PERIOD, PARTNER_NAME
        ";
    }

    /* ===============================
       EXÉCUTION
    =============================== */
    $data = collect(DB::connection('inter_traffic')->select($sql, [
        'start'     => $start,
        'end'       => $end,
        'direction' => $directionDb,
    ]));

    /* ===============================
       STRUCTURATION POUR LA VUE
    =============================== */
    $periods  = $data->pluck('PERIOD')->unique()->sort()->values();
    $partners = $data->groupBy('PARTNER_NAME');

    /* ===============================
       RENDER
    =============================== */
    return view('kpi', [
        'partners'  => $partners,
        'periods'   => $periods,
        'view'      => $view,
        'start'     => $start,
        'end'       => $end,
        'direction' => $directionUi, // IMPORTANT pour le Blade
    ]);
}



public function kpip(Request $request)
{
    /* ===============================
       PARAMÈTRES
    =============================== */
    $view = $request->get('view', 'day'); // day | week | month | year
    $directionUi = $request->get('direction', 'IN'); // IN | OUT

    // Mapping UI -> DB
    $directionMap = [
        'IN'  => 'Incoming',
        'OUT' => 'Outgoing',
    ];
    $directionDb = $directionMap[$directionUi] ?? 'Incoming';

    /* ===============================
       DATES
    =============================== */
    try {
        $start = $request->filled('start_date')
            ? Carbon::parse($request->get('start_date'))->toDateString()
            : now()->startOfMonth()->toDateString();

        $end = $request->filled('end_date')
            ? Carbon::parse($request->get('end_date'))->toDateString()
            : now()->endOfMonth()->toDateString();
    } catch (\Exception $e) {
        $start = now()->startOfMonth()->toDateString();
        $end   = now()->endOfMonth()->toDateString();
    }

    /* ===============================
       PERIOD SQL
    =============================== */
    switch ($view) {
        case 'year':
            $periodSql = "YEAR(event_date)";
            break;

        case 'month':
            $periodSql = "SUBSTR(event_date,1,7)";
            break;

        case 'week':
            // Ex: 2025-W31
            $periodSql = "CONCAT(YEAR(event_date), '-W', LPAD(WEEK(event_date,1),2,'0'))";
            break;

        default: // day
            $periodSql = "event_date";
    }

    /* ===============================
       KPI SQL
    =============================== */
    $sql = "
        SELECT
            call_type AS CALL_DIRECTION,
            {$periodSql} AS PERIOD,
            partner_name AS PARTNER_NAME,
            SUM(attempt) AS ATTEMPTS,
            ROUND((SUM(completed) / NULLIF(SUM(attempt),0)) * 100, 2) AS NER,
            ROUND((SUM(answered) / NULLIF(SUM(attempt),0)) * 100, 2) AS ASR,
            IF(
                SUM(minutes)=0,
                0,
                ROUND((SUM(minutes)*60) / NULLIF(SUM(answered),0))
            ) AS ACD_SEC
        FROM COMPLETION_STAT
        WHERE event_date BETWEEN :start AND :end
          AND partner_name NOT LIKE 'Not Available'
          AND call_type = :direction
        GROUP BY CALL_DIRECTION, PERIOD, PARTNER_NAME
        ORDER BY PERIOD, PARTNER_NAME
    ";

    $data = collect(DB::connection('inter_traffic')->select($sql, [
        'start'     => $start,
        'end'       => $end,
        'direction' => $directionDb,
    ]));

    /* ===============================
       STRUCTURE POUR LE PIVOT
    =============================== */
    $periods  = $data->pluck('PERIOD')->unique()->sort()->values();
    //$partners = $data->groupBy('PARTNER_NAME');

      $partners = $data
    ->groupBy('PARTNER_NAME')
    ->sortByDesc(function ($rows) {
        return $rows->sum('ATTEMPTS');
    });

    return view('kpi.pivot', [
        'partners'  => $partners,
        'periods'   => $periods,
        'view'      => $view,
        'start'     => $start,
        'end'       => $end,
        'direction' => $directionUi,
    ]);
}

public function kpiCoutCarrier(Request $request)
{
    if (session('id') == null) {
        return redirect()->route('home');
    }

    $validated = $request->validate([
        'start_date' => ['nullable', 'date_format:Y-m-d'],
        'end_date' => ['nullable', 'date_format:Y-m-d'],
        'filter_dest_net' => ['nullable', 'string', 'max:255'],
        'filter_carrier' => ['nullable', 'string', 'max:255'],
        'filter_rate' => ['nullable', 'string', 'max:255'],
    ]);

    $start = $validated['start_date'] ?? Carbon::now()->startOfYear()->toDateString();
    $end = $validated['end_date'] ?? Carbon::now()->endOfMonth()->toDateString();
    $filterDestNet = $validated['filter_dest_net'] ?? '';
    $filterCarrier = $validated['filter_carrier'] ?? '';
    $filterRate = $validated['filter_rate'] ?? '';

    $baseQuery = function () use ($start, $end) {
        return DB::connection('inter_traffic')
            ->table('BILLING_STAT')
            ->whereBetween('start_date', [$start, $end])
            ->where('direction', 'like', 'charge')
            ->where('orig_net_name', 'like', 'Togo Mobile Togocel')
            ->where('dest_net_name', 'not like', 'Not available');
    };

    $query = $baseQuery()
        ->select([
            'direction',
            DB::raw('SUBSTR(start_date, 1, 7) AS period'),
            'dest_net_name',
            'carrier_name',
            'rate',
            DB::raw('SUM(minutes) AS minutes'),
        ]);

    foreach ([
        'dest_net_name' => $filterDestNet,
        'carrier_name' => $filterCarrier,
        'rate' => $filterRate,
    ] as $column => $value) {
        if ($value !== '') {
            $query->where($column, $value);
        }
    }

    $results = $query
        ->groupBy('direction', DB::raw('SUBSTR(start_date, 1, 7)'), 'dest_net_name', 'carrier_name', 'rate')
        ->orderBy('direction')
        ->orderBy('period')
        ->orderBy('dest_net_name')
        ->orderBy('carrier_name')
        ->orderBy('rate')
        ->get();

    $filterOptions = [];
    foreach ([
        'dest_net' => 'dest_net_name',
        'carrier' => 'carrier_name',
        'rate' => 'rate',
    ] as $key => $column) {
        $filterOptions[$key] = $baseQuery()
            ->select($column)
            ->distinct()
            ->whereNotNull($column)
            ->where($column, '!=', '')
            ->orderBy($column)
            ->pluck($column);
    }

    $rowCount = $results->count();

    return view('kpi.cout-carrier', compact(
        'results',
        'start',
        'end',
        'filterOptions',
        'filterDestNet',
        'filterCarrier',
        'filterRate',
        'rowCount'
    ));
}

private function normalizeFilterValues(Request $request, string $param): array
{
    $input = $request->input($param, []);
    $values = is_array($input) ? $input : [$input];
    $values = array_map(function ($value) {
        return is_scalar($value) ? trim((string) $value) : '';
    }, $values);

    return array_slice(array_values(array_unique(array_filter($values, function ($value) {
        return $value !== '' && $value !== 'ALL';
    }))), 0, 200);
}

private function appendFilterCondition(array &$where, array &$params, array $filter): void
{
    if (!$filter['value']) {
        return;
    }

    $placeholders = [];
    foreach ($filter['value'] as $index => $value) {
        $parameter = $filter['param'] . '_' . $index;
        $placeholders[] = ':' . $parameter;
        $params[$parameter] = $value;
    }

    $where[] = $filter['column'] . ' IN (' . implode(', ', $placeholders) . ')';
}

private function paginateKpiQuery(Request $request, array $query, string $connectionName = 'inter_traffic'): LengthAwarePaginator
{
    $requestedPerPage = filter_var($request->input('per_page', 100), FILTER_VALIDATE_INT);
    $perPage = in_array($requestedPerPage, [50, 100, 200, 500], true) ? $requestedPerPage : 100;
    $requestedPage = filter_var($request->input('page', 1), FILTER_VALIDATE_INT);
    $page = $requestedPage !== false && $requestedPage >= 1 ? $requestedPage : 1;

    if (empty($query['countSql'])) {
        $total = 1;
    } else {
        $cacheKey = md5($connectionName . "\0" . $query['countSql'] . "\0" . serialize($query['params']));
        try {
            $total = Cache::remember('kpi-group-count:' . $cacheKey, now()->addMinutes(5), function () use ($connectionName, $query) {
                $countRow = DB::connection($connectionName)->selectOne($query['countSql'], $query['params']);
                return (int) ($countRow->aggregate ?? 0);
            });
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error($e->getMessage());
            $total = 0;
        }
    }

    $lastPage = max(1, (int) ceil($total / $perPage));
    $page = min($page, $lastPage);
    $offset = (int) (($page - 1) * $perPage);
    $pagedSql = $query['sql'] . "\n        LIMIT " . (int) $perPage . ' OFFSET ' . $offset;

    try {
        $items = collect(DB::connection($connectionName)->select($pagedSql, $query['params']));
    } catch (\Exception $e) {
        \Illuminate\Support\Facades\Log::error($e->getMessage());
        $items = collect();
    }

    return (new LengthAwarePaginator($items, $total, $perPage, $page, [
        'path' => $request->url(),
        'query' => $request->query(),
    ]))->onEachSide(1)->withQueryString();
}

public function kpiRoming(Request $request)
{
    if (session('id') == null) {
        return redirect()->route('home');
    }

    $query = $this->buildKpiRoamingQuery($request);
    $start = $query['start'];
    $end = $query['end'];
    $filters = $query['filters'];
    $visibleDims = $query['visibleDims'];
    $visibleMetrics = $query['visibleMetrics'];
    $allCols = $query['allCols'];
    $granularity = $query['granularity'];
    $sort = $query['sort'];
    $dir = $query['dir'];

    $monthOptions = [];
    $currentMonth = Carbon::now()->startOfMonth();
    for ($offset = 0; $offset <= 12; $offset++) {
        $monthDate = $currentMonth->copy()->subMonths($offset);
        $monthOptions[] = [
            'value' => $monthDate->format('Y-m'),
            'label' => mb_convert_case($monthDate->locale('fr')->translatedFormat('F Y'), MB_CASE_TITLE, 'UTF-8'),
        ];
    }

    $selectedMonth = $query['month'];
    if ($selectedMonth === '') {
        $resolvedStart = Carbon::createFromFormat('Y-m-d', $start);
        $resolvedEnd = Carbon::createFromFormat('Y-m-d', $end);
        if ($resolvedStart->isSameDay($resolvedStart->copy()->startOfMonth())
            && $resolvedEnd->isSameDay($resolvedEnd->copy()->endOfMonth())) {
            $selectedMonth = $resolvedStart->format('Y-m');
        }
    }

    $results = $this->paginateKpiQuery($request, $query);

    $filterOptions = [];
    try {
        $filterColumns = [
            'direction' => 'call_direction',
            'orig_type' => 'orig_type',
            'dest_type' => 'dest_type',
            'orig_net' => 'orig_net_name',
            'dest_net' => 'dest_net_name',
            'partner' => 'partner_name',
        ];

        $builder = function (string $filterKey, string $direction = 'asc') use ($start, $end, $filters, $filterColumns) {
            $column = $filterColumns[$filterKey];
            $query = DB::connection('inter_traffic')->table('splitted_qos');

            $query->whereBetween('event_date', [$start, $end]);

            foreach ($filters as $key => $config) {
                if ($key !== $filterKey && $config['value']) {
                    $query->whereIn($config['column'], $config['value']);
                }
            }

            $values = $query
                ->select($column)
                ->distinct()
                ->whereNotNull($column)
                ->where($column, '!=', '')
                ->orderBy($column, $direction)
                ->pluck($column)
                ->map(fn ($value) => trim((string) $value))
                ->filter()
                ->unique()
                ->values();

            foreach ($filters[$filterKey]['value'] as $selectedValue) {
                if (!$values->contains($selectedValue)) {
                    $values->push($selectedValue);
                }
            }

            return $values->values()->all();
        };

        foreach ($filterColumns as $key => $column) {
            $filterOptions[$key] = $builder($key, 'asc');
        }
    } catch (\Exception $e) {
        \Log::error($e->getMessage());
        $filterOptions = [
            'direction' => [],
            'orig_type' => [],
            'dest_type' => [],
            'orig_net' => [],
            'dest_net' => [],
            'partner' => [],
        ];
    }

    $filterDirection = $filters['direction']['value'];
    $filterOrigType = $filters['orig_type']['value'];
    $filterDestType = $filters['dest_type']['value'];
    $filterOrigNet = $filters['orig_net']['value'];
    $filterDestNet = $filters['dest_net']['value'];
    $filterPartner = $filters['partner']['value'];
    $periodStart = Carbon::createFromFormat('Y-m-d', $start);
    $periodEnd = Carbon::createFromFormat('Y-m-d', $end);
    $periodLabel = $selectedMonth !== ''
        ? mb_convert_case($periodStart->locale('fr')->translatedFormat('F Y'), MB_CASE_TITLE, 'UTF-8')
            . ' (' . $periodStart->format('d/m/Y') . ' → ' . $periodEnd->format('d/m/Y') . ')'
        : $periodStart->format('d/m/Y') . ' → ' . $periodEnd->format('d/m/Y');

    $granularityLabels = [
        'none' => 'Aucune',
        'day' => 'Jour',
        'week' => 'Semaine',
        'month' => 'Mois',
        'year' => 'Année',
    ];

    $breadcrumb = [[
        'type' => 'period',
        'label' => 'Période',
        'value' => $periodLabel,
    ]];

    if ($granularity !== 'none') {
        $removeGranularityQuery = $request->query();
        unset($removeGranularityQuery['page']);
        $removeGranularityQuery['granularity'] = 'none';
        $breadcrumb[] = [
            'type' => 'filter',
            'label' => 'Granularité',
            'value' => $granularityLabels[$granularity] ?? 'Aucune',
            'column' => 'period',
            'hidden' => false,
            'removeUrl' => route('kpi.roaming', $removeGranularityQuery),
        ];
    }

    $breadcrumbFilters = [
        ['param' => 'filter_direction', 'label' => 'Direction', 'value' => $filterDirection, 'column' => 'direction'],
        ['param' => 'filter_orig_type', 'label' => 'Orig type', 'value' => $filterOrigType, 'column' => 'orig_type'],
        ['param' => 'filter_dest_type', 'label' => 'Dest type', 'value' => $filterDestType, 'column' => 'dest_type'],
        ['param' => 'filter_orig_net', 'label' => 'Orig net', 'value' => $filterOrigNet, 'column' => 'orig_net'],
        ['param' => 'filter_dest_net', 'label' => 'Dest net', 'value' => $filterDestNet, 'column' => 'dest_net'],
        ['param' => 'filter_partner', 'label' => 'Partner', 'value' => $filterPartner, 'column' => 'partner'],
    ];

    foreach ($breadcrumbFilters as $filter) {
        if (!$filter['value']) {
            continue;
        }

        $fullValue = implode(', ', $filter['value']);
        $displayValue = count($filter['value']) > 3
            ? implode(', ', array_slice($filter['value'], 0, 2)) . ' (+' . (count($filter['value']) - 2) . ')'
            : $fullValue;
        $breadcrumb[] = [
            'type' => 'filter',
            'label' => $filter['label'],
            'value' => $displayValue,
            'title' => $fullValue,
            'column' => $filter['column'],
            'hidden' => $filter['column'] !== 'direction' && !in_array($filter['column'], $visibleDims, true),
            'removeUrl' => route('kpi.roaming', \Illuminate\Support\Arr::except($request->query(), [$filter['param'], 'page'])),
        ];
    }

    if ($sort !== '') {
        $breadcrumb[] = [
            'type' => 'filter',
            'label' => 'Tri',
            'value' => $allCols[$sort] . ' ' . ($dir === 'asc' ? '▲' : '▼'),
            'column' => 'sort',
            'removeUrl' => route('kpi.roaming', \Illuminate\Support\Arr::except($request->query(), ['sort', 'dir', 'page'])),
        ];
    }

    if (count($breadcrumb) === 1) {
        $breadcrumb[] = [
            'type' => 'empty',
            'label' => '',
            'value' => 'Aucun filtre',
        ];
    }

    $rowCount = $results->total();

    return view('kpi.roaming', compact(
        'results',
        'start',
        'end',
        'filterOptions',
        'filterDirection',
        'filterOrigType',
        'filterDestType',
        'filterOrigNet',
        'filterDestNet',
        'filterPartner',
        'monthOptions',
        'selectedMonth',
        'visibleDims',
        'visibleMetrics',
        'allCols',
        'breadcrumb',
        'rowCount',
        'granularity',
        'sort',
        'dir'
    ));
}

public function billingRoaming(Request $request)
{
    if (session('id') == null) {
        return redirect()->route('home');
    }

    $query = $this->buildBillingRoamingQuery($request);
    $start = $query['start'];
    $end = $query['end'];
    $filters = $query['filters'];
    $visibleDims = $query['visibleDims'];
    $visibleMetrics = $query['visibleMetrics'];
    $allCols = $query['allCols'];
    $granularity = $query['granularity'];
    $sort = $query['sort'];
    $dir = $query['dir'];

    $monthOptions = [];
    $currentMonth = Carbon::now()->startOfMonth();
    for ($offset = 0; $offset <= 12; $offset++) {
        $monthDate = $currentMonth->copy()->subMonths($offset);
        $monthOptions[] = [
            'value' => $monthDate->format('Y-m'),
            'label' => mb_convert_case($monthDate->locale('fr')->translatedFormat('F Y'), MB_CASE_TITLE, 'UTF-8'),
        ];
    }

    $selectedMonth = $query['month'];
    if ($selectedMonth === '') {
        $resolvedStart = Carbon::createFromFormat('Y-m-d', $start);
        $resolvedEnd = Carbon::createFromFormat('Y-m-d', $end);
        if ($resolvedStart->isSameDay($resolvedStart->copy()->startOfMonth())
            && $resolvedEnd->isSameDay($resolvedEnd->copy()->endOfMonth())) {
            $selectedMonth = $resolvedStart->format('Y-m');
        }
    }

    $results = $this->paginateKpiQuery($request, $query);

    $filterColumns = [
        'financial_type' => 'financial_type',
        'orig_type' => 'orig_type',
        'dest_type' => 'dest_type',
        'orig_net_name' => 'orig_net_name',
        'dest_net_name' => 'dest_net_name',
        'orig_country_name' => 'orig_country_name',
        'dest_country_name' => 'dest_country_name',
        'carrier_name' => 'carrier_name',
        'rate_XOF' => 'rate_XOF',
    ];
    $filterOptions = [];
    foreach ($filterColumns as $key => $column) {
        try {
            $optionQuery = DB::connection('inter_traffic')->table('RI_BILLING')
                ->whereBetween('start_date', [$start, $end]);

            foreach ($filters as $otherKey => $config) {
                if ($otherKey !== $key && $config['value']) {
                    $optionQuery->whereIn($config['column'], $config['value']);
                }
            }

            $valuesQuery = $optionQuery->select($column)
                ->distinct()
                ->whereNotNull($column)
                ->where($column, '!=', '');

            if ($key === 'rate_XOF') {
                $valuesQuery->orderByRaw('CAST(rate_XOF AS DECIMAL(30, 12)) ASC')->orderBy('rate_XOF');
            } else {
                $valuesQuery->orderBy($column);
            }

            $values = $valuesQuery->pluck($column)
                ->map(fn ($value) => trim((string) $value))
                ->filter()
                ->unique()
                ->values();

            foreach ($filters[$key]['value'] as $selectedValue) {
                if (!$values->contains($selectedValue)) {
                    $values->push($selectedValue);
                }
            }
            $filterOptions[$key] = $values->values()->all();
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error($e->getMessage());
            $filterOptions[$key] = [];
        }
    }

    $periodStart = Carbon::createFromFormat('Y-m-d', $start);
    $periodEnd = Carbon::createFromFormat('Y-m-d', $end);
    $periodLabel = $selectedMonth !== ''
        ? mb_convert_case($periodStart->locale('fr')->translatedFormat('F Y'), MB_CASE_TITLE, 'UTF-8')
            . ' (' . $periodStart->format('d/m/Y') . ' → ' . $periodEnd->format('d/m/Y') . ')'
        : $periodStart->format('d/m/Y') . ' → ' . $periodEnd->format('d/m/Y');

    $granularityLabels = [
        'none' => 'Aucune',
        'day' => 'Jour',
        'week' => 'Semaine',
        'month' => 'Mois',
        'year' => 'Année',
    ];
    $breadcrumb = [[
        'type' => 'period',
        'label' => 'Période',
        'value' => $periodLabel,
    ]];

    if ($granularity !== 'day') {
        $removeGranularityQuery = $request->query();
        unset($removeGranularityQuery['page']);
        $removeGranularityQuery['granularity'] = 'day';
        $breadcrumb[] = [
            'type' => 'filter',
            'label' => 'Granularité',
            'value' => $granularityLabels[$granularity] ?? 'Jour',
            'column' => 'period',
            'hidden' => $granularity === 'none',
            'removeUrl' => route('kpi.billing-roaming', $removeGranularityQuery),
        ];
    }

    $breadcrumbFilters = [
        ['key' => 'financial_type', 'label' => 'Type financier'],
        ['key' => 'orig_type', 'label' => 'Orig type'],
        ['key' => 'dest_type', 'label' => 'Dest type'],
        ['key' => 'orig_net_name', 'label' => 'Orig net'],
        ['key' => 'dest_net_name', 'label' => 'Dest net'],
        ['key' => 'orig_country_name', 'label' => 'Orig country'],
        ['key' => 'dest_country_name', 'label' => 'Dest country'],
        ['key' => 'carrier_name', 'label' => 'Carrier'],
        ['key' => 'rate_XOF', 'label' => 'Rate XOF'],
    ];
    foreach ($breadcrumbFilters as $filter) {
        $config = $filters[$filter['key']];
        if (!$config['value']) {
            continue;
        }

        $fullValue = implode(', ', $config['value']);
        $displayValue = count($config['value']) > 3
            ? implode(', ', array_slice($config['value'], 0, 2)) . ' (+' . (count($config['value']) - 2) . ')'
            : $fullValue;
        $breadcrumb[] = [
            'type' => 'filter',
            'label' => $filter['label'],
            'value' => $displayValue,
            'title' => $fullValue,
            'column' => $filter['key'],
            'hidden' => !in_array($filter['key'], $visibleDims, true),
            'removeUrl' => route('kpi.billing-roaming', \Illuminate\Support\Arr::except($request->query(), ['filter_' . $filter['key'], 'page'])),
        ];
    }

    if ($sort !== '') {
        $breadcrumb[] = [
            'type' => 'filter',
            'label' => 'Tri',
            'value' => $allCols[$sort] . ' ' . ($dir === 'asc' ? '▲' : '▼'),
            'column' => 'sort',
            'removeUrl' => route('kpi.billing-roaming', \Illuminate\Support\Arr::except($request->query(), ['sort', 'dir', 'page'])),
        ];
    }

    if (count($breadcrumb) === 1) {
        $breadcrumb[] = ['type' => 'empty', 'label' => '', 'value' => 'Aucun filtre'];
    }

    $rowCount = $results->total();

    return view('kpi.billing-roaming', compact(
        'results',
        'start',
        'end',
        'filters',
        'filterOptions',
        'monthOptions',
        'selectedMonth',
        'visibleDims',
        'visibleMetrics',
        'allCols',
        'breadcrumb',
        'rowCount',
        'granularity',
        'sort',
        'dir'
    ));
}

public function billingRoamingExport(Request $request)
{
    if (session('id') == null) {
        return redirect()->route('home');
    }

    $query = $this->buildBillingRoamingQuery($request);
    $columns = array_values(array_filter(array_keys($query['allCols']), function ($column) use ($query) {
        return in_array($column, $query['visibleDims'], true) || in_array($column, $query['visibleMetrics'], true);
    }));
    $filename = 'billing_roaming_' . $query['start'] . '_' . $query['end'] . '.csv';

    return response()->streamDownload(function () use ($query, $columns) {
        set_time_limit(0);
        $output = fopen('php://output', 'w');
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, array_map(function ($column) use ($query) {
            return $query['allCols'][$column];
        }, $columns), ';');

        $connection = DB::connection('inter_traffic');
        $pdo = $connection->getPdo();
        $pdo->setAttribute(\PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
        try {
            $rowNumber = 0;
            foreach ($connection->cursor($query['sql'], $query['params']) as $row) {
                fputcsv($output, array_map(function ($column) use ($row) {
                    return $row->{$column} ?? '';
                }, $columns), ';');
                if (++$rowNumber % 1000 === 0) {
                    if (ob_get_level() > 0) {
                        ob_flush();
                    }
                    flush();
                }
            }
        } finally {
            fclose($output);
            $pdo->setAttribute(\PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);
        }
    }, $filename, [
        'Content-Type' => 'text/csv; charset=UTF-8',
    ]);
}

public function kpiRoamingExport(Request $request)
{
    if (session('id') == null) {
        return redirect()->route('home');
    }

    $query = $this->buildKpiRoamingQuery($request);
    $allCols = $query['allCols'];
    $columnKeys = array_keys($allCols);
    $columns = array_values(array_filter($columnKeys, function ($key) use ($query) {
        return in_array($key, $query['visibleDims'], true) || in_array($key, $query['visibleMetrics'], true);
    }));

    $resultFields = [
        'period' => 'period',
        'orig_type' => 'orig_type',
        'dest_type' => 'dest_type',
        'orig_net' => 'orig_net_name',
        'dest_net' => 'dest_net_name',
        'partner' => 'partner_name',
        'attempt' => 'attempt',
        'ner' => 'ner',
        'asr' => 'asr',
        'acd_sec' => 'acd_sec',
    ];

    $filename = 'kpi_roaming_' . $query['start'] . '_' . $query['end'] . '.csv';

    return response()->streamDownload(function () use ($query, $columns, $allCols, $resultFields) {
        set_time_limit(0);
        $output = fopen('php://output', 'w');
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, array_map(function ($column) use ($allCols) {
            return $allCols[$column];
        }, $columns), ';');

        $connection = DB::connection('inter_traffic');
        $pdo = $connection->getPdo();
        $pdo->setAttribute(\PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
        try {
            $rowNumber = 0;
            foreach ($connection->cursor($query['sql'], $query['params']) as $row) {
                fputcsv($output, array_map(function ($column) use ($row, $resultFields) {
                    return $row->{$resultFields[$column]} ?? '';
                }, $columns), ';');
                if (++$rowNumber % 1000 === 0) {
                    if (ob_get_level() > 0) {
                        ob_flush();
                    }
                    flush();
                }
            }
        } finally {
            fclose($output);
            $pdo->setAttribute(\PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);
        }
    }, $filename, [
        'Content-Type' => 'text/csv; charset=UTF-8',
    ]);
}

public function roamingOpenings(Request $request)
{
    if (session('id') == null) {
        return redirect()->route('home');
    }

    $data = $this->buildRoamingOpeningsData($request);
    $data['rowCount'] = $data['results']->count();

    return view('kpi.roaming-openings', $data);
}

public function store(Request $request)
{
    if (session('id') == null) {
        return redirect()->route('home');
    }

    $serviceColumns = [
        'postpaid_inbound',
        'postpaid_outbound',
        'camel_inbound',
        'camel_outbound',
        'data_3g_inbound',
        'data_3g_outbound',
        'data_4g_inbound',
        'data_4g_outbound',
        'data_5g_nsa_inbound',
        'data_5g_nsa_outbound',
        'k2r',
        'vrs',
    ];

    $rules = [
        'country' => ['required', 'string', 'max:100'],
        'code' => ['required', 'string', 'max:255'],
        'operator' => ['required', 'string', 'max:150'],
        'return_query' => ['nullable', 'string', 'max:4000'],
    ];
    foreach ($serviceColumns as $column) {
        $rules[$column] = ['nullable', 'in:1'];
    }

    $validator = \Illuminate\Support\Facades\Validator::make($request->all(), $rules);
    if ($validator->fails()) {
        return redirect()->back()->withErrors($validator)->withInput();
    }

    $validated = $validator->validated();
    $connection = DB::connection('mysql');
    $nextNumero = ((int) $connection->table('roaming_openings')->max('numero')) + 1;
    $row = [
        'numero' => $nextNumero,
        'country' => trim($validated['country']),
        'code' => trim($validated['code']),
        'operator' => trim($validated['operator']),
    ];
    foreach ($serviceColumns as $column) {
        $row[$column] = isset($validated[$column]) ? 1 : 0;
    }
    $connection->table('roaming_openings')->insert($row);

    $query = $this->roamingOpeningsReturnQuery($validated['return_query'] ?? '');

    return redirect()
        ->route('kpi.roaming-openings', $query)
        ->with('success', 'Ouverture ajoutée avec succès.');
}

public function update(Request $request, $id)
{
    if (session('id') == null) {
        return redirect()->route('home');
    }

    $connection = DB::connection('mysql');
    abort_unless($connection->table('roaming_openings')->where('id', $id)->exists(), 404);

    $serviceColumns = [
        'postpaid_inbound',
        'postpaid_outbound',
        'camel_inbound',
        'camel_outbound',
        'data_3g_inbound',
        'data_3g_outbound',
        'data_4g_inbound',
        'data_4g_outbound',
        'data_5g_nsa_inbound',
        'data_5g_nsa_outbound',
        'k2r',
        'vrs',
    ];
    $rules = [
        'country' => ['required', 'string', 'max:100'],
        'code' => ['required', 'string', 'max:255'],
        'operator' => ['required', 'string', 'max:150'],
        'return_query' => ['nullable', 'string', 'max:4000'],
    ];
    foreach ($serviceColumns as $column) {
        $rules[$column] = ['nullable', 'in:1'];
    }

    $validator = \Illuminate\Support\Facades\Validator::make($request->all(), $rules);
    if ($validator->fails()) {
        $oldInput = array_merge($request->except(['_token', '_method']), [
            'opening_mode' => 'edit',
            'opening_id' => $id,
        ]);
        return redirect()->back()->withErrors($validator)->withInput($oldInput);
    }

    $validated = $validator->validated();
    $values = [
        'country' => trim($validated['country']),
        'code' => trim($validated['code']),
        'operator' => trim($validated['operator']),
    ];
    foreach ($serviceColumns as $column) {
        $values[$column] = isset($validated[$column]) ? 1 : 0;
    }
    $connection->table('roaming_openings')->where('id', $id)->update($values);

    return redirect()
        ->route('kpi.roaming-openings', $this->roamingOpeningsReturnQuery($validated['return_query'] ?? ''))
        ->with('success', 'Ouverture modifiée avec succès.');
}

public function destroy(Request $request, $id)
{
    if (session('id') == null) {
        return redirect()->route('home');
    }

    $deleted = DB::connection('mysql')->table('roaming_openings')->where('id', $id)->delete();
    abort_unless($deleted, 404);

    return redirect()
        ->route('kpi.roaming-openings', $this->roamingOpeningsReturnQuery($request->input('return_query', '')))
        ->with('success', 'Ouverture supprimée avec succès.');
}

private function roamingOpeningsReturnQuery($queryString)
{
    $query = [];
    parse_str($queryString, $query);

    $serviceColumns = [
        'postpaid_inbound',
        'postpaid_outbound',
        'camel_inbound',
        'camel_outbound',
        'data_3g_inbound',
        'data_3g_outbound',
        'data_4g_inbound',
        'data_4g_outbound',
        'data_5g_nsa_inbound',
        'data_5g_nsa_outbound',
        'k2r',
        'vrs',
    ];
    $allowedQueryKeys = array_merge(
        ['filter_country', 'filter_code', 'filter_operator'],
        array_map(function ($column) {
            return 'filter_' . $column;
        }, $serviceColumns),
        ['cols']
    );
    $query = array_intersect_key($query, array_flip($allowedQueryKeys));
    if (isset($query['cols']) && is_array($query['cols'])) {
        $allowedColumns = array_merge(['country', 'code', 'operator'], $serviceColumns);
        $query['cols'] = array_values(array_intersect($query['cols'], $allowedColumns));
    }

    return $query;
}

public function roamingOpeningsExport(Request $request)
{
    if (session('id') == null) {
        return redirect()->route('home');
    }

    $data = $this->buildRoamingOpeningsData($request);
    $columnLabels = [
        'country' => 'Pays',
        'code' => 'Code',
        'operator' => 'Opérateur',
        'postpaid_inbound' => 'Postpaid Inbound',
        'postpaid_outbound' => 'Postpaid Outbound',
        'camel_inbound' => 'Camel Inbound',
        'camel_outbound' => 'Camel Outbound',
        'data_3g_inbound' => 'Data 3G Inbound',
        'data_3g_outbound' => 'Data 3G Outbound',
        'data_4g_inbound' => 'Data 4G Inbound',
        'data_4g_outbound' => 'Data 4G Outbound',
        'data_5g_nsa_inbound' => 'Data 5G N-SA Inbound',
        'data_5g_nsa_outbound' => 'Data 5G N-SA Outbound',
        'k2r' => 'K2R',
        'vrs' => 'VRS',
    ];
    $serviceColumns = array_slice(array_keys($columnLabels), 3);
    $visibleCols = $data['visibleCols'];

    return response()->streamDownload(function () use ($data, $columnLabels, $serviceColumns, $visibleCols) {
        $output = fopen('php://output', 'w');
        fwrite($output, "\xEF\xBB\xBF");
        fputcsv($output, array_map(function ($column) use ($columnLabels) {
            return $columnLabels[$column];
        }, $visibleCols), ';');

        foreach ($data['results'] as $row) {
            fputcsv($output, array_map(function ($column) use ($row, $serviceColumns) {
                if (in_array($column, $serviceColumns, true)) {
                    return (int) $row->{$column} === 1 ? 'Ouvert' : 'Non ouvert';
                }

                return $row->{$column} ?? '';
            }, $visibleCols), ';');
        }

        fclose($output);
    }, 'roaming_openings.csv', [
        'Content-Type' => 'text/csv; charset=UTF-8',
    ]);
}

private function buildRoamingOpeningsData(Request $request)
{
    $serviceColumns = [
        'postpaid_inbound',
        'postpaid_outbound',
        'camel_inbound',
        'camel_outbound',
        'data_3g_inbound',
        'data_3g_outbound',
        'data_4g_inbound',
        'data_4g_outbound',
        'data_5g_nsa_inbound',
        'data_5g_nsa_outbound',
        'k2r',
        'vrs',
    ];
    $allColumns = array_merge(['country', 'code', 'operator'], $serviceColumns);

    $rules = [
        'filter_country' => ['nullable', 'string', 'max:255'],
        'filter_code' => ['nullable', 'string', 'max:255'],
        'filter_operator' => ['nullable', 'string', 'max:255'],
    ];
    foreach ($serviceColumns as $column) {
        $rules['filter_' . $column] = ['nullable', 'string', 'in:0,1'];
    }
    $validated = $request->validate($rules);

    $filterColumns = [
        'filter_country' => 'country',
        'filter_code' => 'code',
        'filter_operator' => 'operator',
    ];
    foreach ($serviceColumns as $column) {
        $filterColumns['filter_' . $column] = $column;
    }

    $selectedFilters = [];
    $where = [];
    $params = [];
    foreach ($filterColumns as $filterName => $column) {
        $value = $validated[$filterName] ?? '';
        $selectedFilters[$filterName] = $value;
        if ($value !== '') {
            if (in_array($filterName, ['filter_country', 'filter_code', 'filter_operator'], true)) {
                $where[] = '`' . $column . '` LIKE ?';
                $params[] = '%' . $value . '%';
            } else {
                $where[] = '`' . $column . '` = ?';
                $params[] = $value;
            }
        }
    }

    $requestedColumns = $request->input('cols', []);
    if (!is_array($requestedColumns)) {
        $requestedColumns = [$requestedColumns];
    }
    $visibleCols = array_values(array_unique(array_filter(
        $allColumns,
        function ($column) use ($requestedColumns) {
            return in_array($column, $requestedColumns, true);
        }
    )));
    if (empty($visibleCols)) {
        $visibleCols = $allColumns;
    }

    $rowColumns = array_merge(['id'], $allColumns);
    $selectColumns = implode(', ', array_map(function ($column) {
        return '`' . $column . '`';
    }, $rowColumns));
    $sql = 'SELECT `id`, ' . $selectColumns . ' FROM `roaming_openings`';
    if (!empty($where)) {
        $sql .= ' WHERE ' . implode(' AND ', $where);
    }
    $sql .= ' ORDER BY `country`, `operator`';

    $results = collect(DB::connection('mysql')->select($sql, $params));

    $filterOptions = [];
    foreach ([
        'country' => 'country',
        'code' => 'code',
        'operator' => 'operator',
    ] as $key => $column) {
        $filterOptions[$key] = DB::connection('mysql')
            ->table('roaming_openings')
            ->selectRaw('DISTINCT TRIM(`' . $column . '`) AS value')
            ->whereNotNull($column)
            ->whereRaw('TRIM(`' . $column . '`) <> ?', [''])
            ->orderBy('value')
            ->pluck('value')
            ->map(function ($value) {
                return trim((string) $value);
            })
            ->filter(function ($value) {
                return $value !== '';
            })
            ->unique()
            ->values();
    }

    return compact(
        'results',
        'filterOptions',
        'selectedFilters',
        'visibleCols',
        'allColumns'
    );
}

private function buildKpiRoamingQuery(Request $request)
{
    $defaultStart = now()->startOfMonth()->toDateString();
    $defaultEnd = now()->endOfMonth()->toDateString();
    $parseDate = function ($value, string $default) {
        if (!$value) {
            return $default;
        }

        try {
            $date = Carbon::createFromFormat('Y-m-d', $value);
            return $date && $date->format('Y-m-d') === $value
                ? $date->toDateString()
                : $default;
        } catch (\Exception $e) {
            return $default;
        }
    };

    $requestedMonth = trim((string) $request->input('month', ''));
    $month = '';
    $monthDate = null;
    if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $requestedMonth) === 1) {
        try {
            $candidateMonth = Carbon::createFromFormat('!Y-m', $requestedMonth);
            if ($candidateMonth && $candidateMonth->format('Y-m') === $requestedMonth) {
                $month = $requestedMonth;
                $monthDate = $candidateMonth;
            }
        } catch (\Exception $e) {
            $month = '';
        }
    }

    if ($monthDate) {
        $start = $monthDate->copy()->startOfMonth()->toDateString();
        $end = $monthDate->copy()->endOfMonth()->toDateString();
    } else {
        $start = $parseDate($request->input('start_date'), $defaultStart);
        $end = $parseDate($request->input('end_date'), $defaultEnd);
        if (Carbon::parse($start)->gt(Carbon::parse($end))) {
            [$start, $end] = [$end, $start];
        }
    }

    $filters = [
        'direction' => ['column' => 'call_direction', 'value' => $this->normalizeFilterValues($request, 'filter_direction'), 'param' => 'direction'],
        'orig_type' => ['column' => 'orig_type', 'value' => $this->normalizeFilterValues($request, 'filter_orig_type'), 'param' => 'orig_type'],
        'dest_type' => ['column' => 'dest_type', 'value' => $this->normalizeFilterValues($request, 'filter_dest_type'), 'param' => 'dest_type'],
        'orig_net' => ['column' => 'orig_net_name', 'value' => $this->normalizeFilterValues($request, 'filter_orig_net'), 'param' => 'orig_net'],
        'dest_net' => ['column' => 'dest_net_name', 'value' => $this->normalizeFilterValues($request, 'filter_dest_net'), 'param' => 'dest_net'],
        'partner' => ['column' => 'partner_name', 'value' => $this->normalizeFilterValues($request, 'filter_partner'), 'param' => 'partner'],
    ];

    $where = ['event_date BETWEEN :start AND :end'];
    $params = ['start' => $start, 'end' => $end];
    foreach ($filters as $config) {
        $this->appendFilterCondition($where, $params, $config);
    }

    $allCols = [
        'orig_type' => 'Orig type',
        'dest_type' => 'Dest type',
        'orig_net' => 'Orig net',
        'dest_net' => 'Dest net',
        'partner' => 'Partner',
        'attempt' => 'Attempt',
        'ner' => 'NER',
        'asr' => 'ASR',
        'acd_sec' => 'ACD sec',
    ];
    $dimensionColumns = [
        'orig_type' => 'orig_type',
        'dest_type' => 'dest_type',
        'orig_net' => 'orig_net_name',
        'dest_net' => 'dest_net_name',
        'partner' => 'partner_name',
    ];
    $metricExpressions = [
        'attempt' => 'SUM(attempt) AS attempt',
        'ner' => "CONCAT(ROUND((SUM(completed) / NULLIF(SUM(attempt), 0)) * 100), '%') AS ner",
        'asr' => "CONCAT(ROUND((SUM(answered) / NULLIF(SUM(attempt), 0)) * 100), '%') AS asr",
        'acd_sec' => 'IF(SUM(answered) = 0, 0, ROUND(SUM(duration) / SUM(answered))) AS acd_sec',
    ];

    $granularity = strtolower(trim((string) $request->input('granularity', 'none')));
    $allowedGranularities = ['none', 'day', 'week', 'month', 'year'];
    $granularity = in_array($granularity, $allowedGranularities, true) ? $granularity : 'none';
    $periodExpressions = [
        'day' => 'event_date',
        'week' => 'DATE_SUB(event_date, INTERVAL WEEKDAY(event_date) DAY)',
        'month' => "DATE_FORMAT(event_date, '%Y-%m-01')",
        'year' => "DATE_FORMAT(event_date, '%Y-01-01')",
    ];

    $allCols = [
        'orig_type' => 'Orig type',
        'dest_type' => 'Dest type',
        'orig_net' => 'Orig net',
        'dest_net' => 'Dest net',
        'partner' => 'Partner',
        'attempt' => 'Attempt',
        'ner' => 'NER',
        'asr' => 'ASR',
        'acd_sec' => 'ACD sec',
    ];

    $dimensionColumns = [
        'orig_type' => 'orig_type',
        'dest_type' => 'dest_type',
        'orig_net' => 'orig_net_name',
        'dest_net' => 'dest_net_name',
        'partner' => 'partner_name',
    ];

    if ($granularity !== 'none') {
        $periodExpression = $periodExpressions[$granularity] ?? 'event_date';
        $dimensionColumns = ['period' => 'period'] + $dimensionColumns;
        $allCols = ['period' => 'Période'] + $allCols;
    }

    $requestedCols = $request->input('cols');
    if (is_string($requestedCols)) {
        $requestedCols = explode(',', $requestedCols);
    }
    $requestedCols = is_array($requestedCols) ? array_values(array_filter(array_map(function ($column) {
        return is_string($column) ? trim($column) : '';
    }, $requestedCols), function ($column) {
        return $column !== '';
    })) : [];

    if (!$requestedCols) {
        $requestedCols = array_keys($allCols);
    } else {
        $requestedCols = array_values(array_unique(array_filter($requestedCols, function ($column) use ($allCols) {
            return array_key_exists($column, $allCols);
        })));
    }

    $visibleDims = array_values(array_filter(array_keys($dimensionColumns), function ($column) use ($requestedCols, $granularity) {
        return $column === 'period' ? $granularity !== 'none' : in_array($column, $requestedCols, true);
    }));
    if ($granularity !== 'none') {
        $visibleDims = array_values(array_unique(array_merge(['period'], $visibleDims)));
    }

    $metricExpressions = [
        'attempt' => 'SUM(attempt) AS attempt',
        'ner' => "CONCAT(ROUND((SUM(completed) / NULLIF(SUM(attempt), 0)) * 100), '%') AS ner",
        'asr' => "CONCAT(ROUND((SUM(answered) / NULLIF(SUM(attempt), 0)) * 100), '%') AS asr",
        'acd_sec' => 'IF(SUM(answered) = 0, 0, ROUND(SUM(duration) / SUM(answered))) AS acd_sec',
    ];

    $visibleMetrics = array_values(array_filter(array_keys($metricExpressions), function ($column) use ($requestedCols) {
        return in_array($column, $requestedCols, true);
    }));
    if (!$visibleDims && !$visibleMetrics) {
        $visibleMetrics = ['attempt'];
    }

    $select = [];
    if ($granularity !== 'none') {
        $select[] = $periodExpressions[$granularity] . ' AS period';
    }
    foreach ($visibleDims as $dimension) {
        if ($dimension === 'period') {
            continue;
        }
        $select[] = $dimensionColumns[$dimension];
    }
    foreach ($visibleMetrics as $metric) {
        $select[] = $metricExpressions[$metric];
    }

    $orderColumns = ['period', 'orig_net', 'dest_net', 'partner', 'orig_type', 'dest_type'];
    $preferredOrder = array_values(array_filter($orderColumns, function ($column) use ($visibleDims) {
        return in_array($column, $visibleDims, true);
    }));
    $orderBy = array_values(array_unique(array_merge($preferredOrder, $visibleDims)));

    $sortExpressions = [];
    foreach ($visibleDims as $dimension) {
        $sortExpressions[$dimension] = $dimension === 'period'
            ? 'period'
            : $dimensionColumns[$dimension];
    }
    $metricSortExpressions = [
        'attempt' => 'SUM(attempt)',
        'ner' => 'ROUND((SUM(completed) / NULLIF(SUM(attempt), 0)) * 100)',
        'asr' => 'ROUND((SUM(answered) / NULLIF(SUM(attempt), 0)) * 100)',
        'acd_sec' => 'IF(SUM(answered) = 0, 0, ROUND(SUM(duration) / SUM(answered)))',
    ];
    foreach ($visibleMetrics as $metric) {
        $sortExpressions[$metric] = $metricSortExpressions[$metric];
    }
    $requestedSort = trim((string) $request->input('sort', ''));
    $sortInput = $request->input('sort', '');
    $requestedSort = is_string($sortInput) ? trim($sortInput) : '';
    $sort = array_key_exists($requestedSort, $sortExpressions) ? $requestedSort : '';
    $dirInput = $request->input('dir', 'asc');
    $requestedDir = is_string($dirInput) ? strtolower(trim($dirInput)) : 'asc';
    $dir = in_array($requestedDir, ['asc', 'desc'], true) ? $requestedDir : 'asc';
    if ($sort === '') {
        $dir = 'asc';
    }

    $sql = 'SELECT ' . implode(",\n            ", $select) . "\n        FROM splitted_qos\n        WHERE " . implode(' AND ', $where);
    if ($visibleDims) {
        $sql .= "\n        GROUP BY " . implode(', ', array_map(function ($dimension) use ($dimensionColumns) {
            return $dimensionColumns[$dimension];
        }, $visibleDims));
    }
    $orderExpressions = [];
    if ($sort !== '') {
        $sortExpression = $sortExpressions[$sort];
        if (in_array($sort, $visibleDims, true)) {
            $orderExpressions[] = $sortExpression . ' IS NULL ASC';
        }
        $orderExpressions[] = $sortExpression . ' ' . strtoupper($dir);
    }
    foreach ($orderBy as $dimension) {
        if ($dimension === $sort) {
            continue;
        }
        $orderExpressions[] = $dimension === 'period' ? 'period DESC' : $dimensionColumns[$dimension];
    }
    if ($orderExpressions) {
        $sql .= "\n        ORDER BY " . implode(', ', $orderExpressions);
    }

    $countSql = '';
    if ($visibleDims) {
        $countGroupColumns = array_map(function ($dimension) use ($dimensionColumns, $periodExpressions, $granularity) {
            return $dimension === 'period' ? $periodExpressions[$granularity] : $dimensionColumns[$dimension];
        }, $visibleDims);
        $countSql = 'SELECT COUNT(*) AS aggregate FROM (SELECT 1 FROM splitted_qos WHERE '
            . implode(' AND ', $where) . ' GROUP BY ' . implode(', ', $countGroupColumns) . ') AS grouped_rows';
    }

    return compact('sql', 'countSql', 'params', 'start', 'end', 'filters', 'month', 'visibleDims', 'visibleMetrics', 'allCols', 'granularity', 'sort', 'dir');
}

private function buildBillingRoamingQuery(Request $request)
{
    $defaultStart = now()->startOfMonth()->toDateString();
    $defaultEnd = now()->endOfMonth()->toDateString();
    $parseDate = function ($value, string $default) {
        if (!$value) {
            return $default;
        }

        try {
            $date = Carbon::createFromFormat('Y-m-d', $value);
            return $date && $date->format('Y-m-d') === $value ? $date->toDateString() : $default;
        } catch (\Exception $e) {
            return $default;
        }
    };

    $requestedMonth = trim((string) $request->input('month', ''));
    $month = '';
    $monthDate = null;
    if (preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $requestedMonth) === 1) {
        try {
            $candidateMonth = Carbon::createFromFormat('!Y-m', $requestedMonth);
            if ($candidateMonth && $candidateMonth->format('Y-m') === $requestedMonth) {
                $month = $requestedMonth;
                $monthDate = $candidateMonth;
            }
        } catch (\Exception $e) {
            $month = '';
        }
    }

    if ($monthDate) {
        $start = $monthDate->copy()->startOfMonth()->toDateString();
        $end = $monthDate->copy()->endOfMonth()->toDateString();
    } else {
        $start = $parseDate($request->input('start_date'), $defaultStart);
        $end = $parseDate($request->input('end_date'), $defaultEnd);
        if (Carbon::parse($start)->gt(Carbon::parse($end))) {
            [$start, $end] = [$end, $start];
        }
    }

    $filters = [
        'financial_type' => ['column' => 'financial_type', 'value' => $this->normalizeFilterValues($request, 'filter_financial_type'), 'param' => 'financial_type'],
        'orig_type' => ['column' => 'orig_type', 'value' => $this->normalizeFilterValues($request, 'filter_orig_type'), 'param' => 'orig_type'],
        'dest_type' => ['column' => 'dest_type', 'value' => $this->normalizeFilterValues($request, 'filter_dest_type'), 'param' => 'dest_type'],
        'orig_net_name' => ['column' => 'orig_net_name', 'value' => $this->normalizeFilterValues($request, 'filter_orig_net_name'), 'param' => 'orig_net_name'],
        'dest_net_name' => ['column' => 'dest_net_name', 'value' => $this->normalizeFilterValues($request, 'filter_dest_net_name'), 'param' => 'dest_net_name'],
        'orig_country_name' => ['column' => 'orig_country_name', 'value' => $this->normalizeFilterValues($request, 'filter_orig_country_name'), 'param' => 'orig_country_name'],
        'dest_country_name' => ['column' => 'dest_country_name', 'value' => $this->normalizeFilterValues($request, 'filter_dest_country_name'), 'param' => 'dest_country_name'],
        'carrier_name' => ['column' => 'carrier_name', 'value' => $this->normalizeFilterValues($request, 'filter_carrier_name'), 'param' => 'carrier_name'],
        'rate_XOF' => ['column' => 'rate_XOF', 'value' => $this->normalizeFilterValues($request, 'filter_rate_XOF'), 'param' => 'rate_XOF'],
    ];

    $where = ['start_date BETWEEN :start AND :end'];
    $params = ['start' => $start, 'end' => $end];
    foreach ($filters as $config) {
        $this->appendFilterCondition($where, $params, $config);
    }

    $allCols = [
        'financial_type' => 'Type financier',
        'period' => 'Période',
        'orig_type' => 'Orig type',
        'dest_type' => 'Dest type',
        'orig_net_name' => 'Orig net',
        'dest_net_name' => 'Dest net',
        'orig_country_name' => 'Orig country',
        'dest_country_name' => 'Dest country',
        'carrier_name' => 'Carrier',
        'rate_XOF' => 'Rate XOF',
        'nb_calls' => 'Nb appels',
        'minutes' => 'Minutes',
        'amount_XOF' => 'Montant XOF',
    ];
    $dimensionColumns = [
        'financial_type' => 'financial_type',
        'orig_type' => 'orig_type',
        'dest_type' => 'dest_type',
        'orig_net_name' => 'orig_net_name',
        'dest_net_name' => 'dest_net_name',
        'orig_country_name' => 'orig_country_name',
        'dest_country_name' => 'dest_country_name',
        'carrier_name' => 'carrier_name',
        'rate_XOF' => 'rate_XOF',
    ];
    $metricExpressions = [
        'nb_calls' => 'SUM(nb_calls) AS nb_calls',
        'minutes' => 'SUM(minutes) AS minutes',
        'amount_XOF' => 'SUM(amount_XOF) AS amount_XOF',
    ];

    $granularity = strtolower(trim((string) $request->input('granularity', 'day')));
    $allowedGranularities = ['none', 'day', 'week', 'month', 'year'];
    $granularity = in_array($granularity, $allowedGranularities, true) ? $granularity : 'day';
    $periodExpressions = [
        'day' => 'start_date',
        'week' => 'DATE_SUB(start_date, INTERVAL WEEKDAY(start_date) DAY)',
        'month' => "DATE_FORMAT(start_date, '%Y-%m-01')",
        'year' => "DATE_FORMAT(start_date, '%Y-01-01')",
    ];

    $defaultCols = ['financial_type', 'period', 'orig_type', 'dest_type', 'nb_calls', 'minutes', 'amount_XOF'];
    $requestedCols = $request->input('cols');
    if (is_string($requestedCols)) {
        $requestedCols = explode(',', $requestedCols);
    }
    $requestedCols = is_array($requestedCols)
        ? array_values(array_filter(array_map(function ($column) {
            return is_string($column) ? trim($column) : '';
        }, $requestedCols), function ($column) {
            return $column !== '';
        }))
        : [];
    if (!$requestedCols) {
        $requestedCols = $defaultCols;
    } else {
        $requestedCols = array_values(array_unique(array_filter($requestedCols, function ($column) use ($allCols) {
            return array_key_exists($column, $allCols);
        })));
    }

    $visibleDims = array_values(array_filter(array_keys($dimensionColumns), function ($column) use ($requestedCols) {
        return in_array($column, $requestedCols, true);
    }));
    if ($granularity !== 'none') {
        array_unshift($visibleDims, 'period');
    }
    $visibleMetrics = array_values(array_filter(array_keys($metricExpressions), function ($column) use ($requestedCols) {
        return in_array($column, $requestedCols, true);
    }));
    if (!$visibleDims && !$visibleMetrics) {
        $visibleMetrics = ['nb_calls'];
    }

    $select = [];
    if ($granularity !== 'none') {
        $select[] = $periodExpressions[$granularity] . ' AS period';
    }
    foreach ($visibleDims as $dimension) {
        if ($dimension !== 'period') {
            $select[] = $dimensionColumns[$dimension];
        }
    }
    foreach ($visibleMetrics as $metric) {
        $select[] = $metricExpressions[$metric];
    }

    $groupColumns = [];
    $countGroupColumns = [];
    foreach ($visibleDims as $dimension) {
        $groupColumns[] = $dimension === 'period' ? 'period' : $dimensionColumns[$dimension];
        $countGroupColumns[] = $dimension === 'period' ? $periodExpressions[$granularity] : $dimensionColumns[$dimension];
    }

    $sortExpressions = [];
    foreach ($visibleDims as $dimension) {
        if ($dimension === 'period') {
            $sortExpressions[$dimension] = 'period';
        } elseif ($dimension === 'rate_XOF') {
            $sortExpressions[$dimension] = 'CAST(rate_XOF AS DECIMAL(20,6))';
        } else {
            $sortExpressions[$dimension] = $dimensionColumns[$dimension];
        }
    }
    $metricSortExpressions = [
        'nb_calls' => 'SUM(nb_calls)',
        'minutes' => 'SUM(minutes)',
        'amount_XOF' => 'SUM(amount_XOF)',
    ];
    foreach ($visibleMetrics as $metric) {
        $sortExpressions[$metric] = $metricSortExpressions[$metric];
    }
    $sortInput = $request->input('sort', '');
    $requestedSort = is_string($sortInput) ? trim($sortInput) : '';
    $sort = array_key_exists($requestedSort, $sortExpressions) ? $requestedSort : '';
    $dirInput = $request->input('dir', 'asc');
    $requestedDir = is_string($dirInput) ? strtolower(trim($dirInput)) : 'asc';
    $dir = in_array($requestedDir, ['asc', 'desc'], true) ? $requestedDir : 'asc';
    if ($sort === '') {
        $dir = 'asc';
    }

    $sql = 'SELECT ' . implode(",\n            ", $select) . "\n        FROM RI_BILLING\n        WHERE " . implode(' AND ', $where);
    if ($groupColumns) {
        $sql .= "\n        GROUP BY " . implode(', ', $groupColumns);
    }

    $orderExpressions = [];
    if ($sort !== '') {
        $sortExpression = $sortExpressions[$sort];
        if (in_array($sort, $visibleDims, true)) {
            $orderExpressions[] = $sortExpression . ' IS NULL ASC';
        }
        $orderExpressions[] = $sortExpression . ' ' . strtoupper($dir);
    }
    foreach ($groupColumns as $index => $column) {
        $dimension = $visibleDims[$index];
        if ($dimension === $sort) {
            continue;
        }
        $orderExpressions[] = $column === 'period' ? 'period DESC' : $column;
    }
    if ($orderExpressions) {
        $sql .= "\n        ORDER BY " . implode(', ', $orderExpressions);
    }

    $countSql = $countGroupColumns
        ? 'SELECT COUNT(*) AS aggregate FROM (SELECT 1 FROM RI_BILLING WHERE ' . implode(' AND ', $where)
            . ' GROUP BY ' . implode(', ', $countGroupColumns) . ') AS grouped_rows'
        : '';

    return compact('start', 'end', 'filters', 'visibleDims', 'visibleMetrics', 'allCols', 'granularity', 'sql', 'countSql', 'params', 'month', 'sort', 'dir');
}

public function KpinCarrier(Request $request)
{
    /* ===============================
       PARAMÈTRES
    =============================== */
    $view      = $request->get('view', 'day');
    $direction = $request->get('direction', 'ORIGINATED');
    $network   = $request->get('network', 'ALL');
    $partner   = $request->get('partner', 'ALL');

    try {
        $start = $request->filled('start_date')
            ? Carbon::parse($request->get('start_date'))->toDateString()
            : now()->startOfMonth()->toDateString();

        $end = $request->filled('end_date')
            ? Carbon::parse($request->get('end_date'))->toDateString()
            : now()->endOfMonth()->toDateString();
    } catch (\Exception $e) {
        $start = now()->startOfMonth()->toDateString();
        $end   = now()->endOfMonth()->toDateString();
    }

    switch ($view) {
        case 'week':
            $periodSql = "YEARWEEK(event_date, 1)";
            break;
        case 'month':
            $periodSql = "DATE_FORMAT(event_date,'%Y-%m')";
            break;
        case 'year':
            $periodSql = "YEAR(event_date)";
            break;
        default:
            $periodSql = "event_date";
    }

    if ($direction === 'ORIGINATED') {
        $networkField = 'orig_net_name';
        $callType     = 'Incoming';
    } else {
        $networkField = 'dest_net_name';
        $callType     = 'Outgoing';
    }

    $filters = "
        event_date BETWEEN :start AND :end
        AND call_type = :callType
        AND {$networkField} NOT LIKE 'Not Available'
        AND partner_name NOT LIKE 'Not Available'
    ";

    if ($network !== 'ALL') {
        $filters .= " AND {$networkField} = :network";
    }

    if ($partner !== 'ALL') {
        $filters .= " AND partner_name = :partner";
    }

    $sql = "
        SELECT
            call_type AS CALL_DIRECTION,
            {$periodSql} AS PERIOD,
            {$networkField} AS NETWORK_NAME,
            partner_name AS PARTNER_NAME,
            SUM(attempt) AS ATTEMPTS,
            SUM(minutes) AS MINUTES,
            ROUND((SUM(completed)/NULLIF(SUM(attempt),0))*100,2) AS NER,
            ROUND((SUM(answered)/NULLIF(SUM(attempt),0))*100,2) AS ASR,
            IF(
                SUM(minutes)=0,
                0,
                ROUND((SUM(minutes)*60)/NULLIF(SUM(answered),0))
            ) AS ACD_SEC
        FROM COMPLETION_STAT
        WHERE {$filters}
        GROUP BY CALL_DIRECTION, PERIOD, NETWORK_NAME, PARTNER_NAME
    ";

    $bindings = [
        'start'    => $start,
        'end'      => $end,
        'callType' => $callType,
    ];

    if ($network !== 'ALL') {
        $bindings['network'] = $network;
    }
    if ($partner !== 'ALL') {
        $bindings['partner'] = $partner;
    }

    $data = collect(DB::connection('inter_traffic')->select($sql, $bindings));

    if ($view === 'week') {
        $data = $data->map(function ($row) {
            $year = substr($row->PERIOD, 0, 4);
            $week = substr($row->PERIOD, 4, 2);
            $row->PERIOD_LABEL = "{$year}-W{$week}";
            return $row;
        });
    }

    $networksList = $data->pluck('NETWORK_NAME')->unique()->sort()->values();
    $partnersList = $data->pluck('PARTNER_NAME')->unique()->sort()->values();

    $periods = $view === 'week'
        ? $data->pluck('PERIOD_LABEL')->unique()->sort()->values()
        : $data->pluck('PERIOD')->unique()->sort()->values();

    $networks = $data
        ->groupBy('NETWORK_NAME')
        ->sortByDesc(fn ($rows) => $rows->sum('ATTEMPTS'))
        ->map(fn ($rows) => $rows->groupBy('PARTNER_NAME'));

    return view('kpi.network_carrier', compact(
        'networks',
        'networksList',
        'partnersList',
        'periods',
        'direction',
        'view',
        'start',
        'end',
        'network',
        'partner'
    ));
}

    private function dailySql()
    {
        return "
            SELECT
                call_type AS CALL_DIRECTION,
                DATE(event_date) AS PERIOD,
                DAY(event_date) AS DAY_NUM,
                partner_name AS PARTNER_NAME,
                SUM(attempt) AS ATTEMPTS,
                ROUND((SUM(completed) / NULLIF(SUM(attempt),0)) * 100, 2) AS NER,
                ROUND((SUM(answered) / NULLIF(SUM(attempt),0)) * 100, 2) AS ASR,
                IF(SUM(minutes)=0,0,
                    ROUND((SUM(minutes)*60) / NULLIF(SUM(answered),0),2)
                ) AS ACD_SEC
            FROM COMPLETION_STAT
            WHERE event_date BETWEEN :start AND :end
              AND partner_name <> 'Not Available'
            GROUP BY CALL_DIRECTION, PERIOD, DAY_NUM, PARTNER_NAME
            ORDER BY CALL_DIRECTION, PERIOD, PARTNER_NAME
        ";
    }

    private function monthlySql()
    {
        return "
            SELECT
                call_type AS CALL_DIRECTION,
                SUBSTR(event_date,1,7) AS PERIOD,
                partner_name AS PARTNER_NAME,
                SUM(attempt) AS ATTEMPTS,
                ROUND((SUM(completed) / NULLIF(SUM(attempt),0)) * 100, 2) AS NER,
                ROUND((SUM(answered) / NULLIF(SUM(attempt),0)) * 100, 2) AS ASR,
                IF(SUM(minutes)=0,0,
                    ROUND((SUM(minutes)*60) / NULLIF(SUM(answered),0),2)
                ) AS ACD_SEC
            FROM COMPLETION_STAT
            WHERE event_date BETWEEN :start AND :end
              AND partner_name <> 'Not Available'
            GROUP BY CALL_DIRECTION, PERIOD, PARTNER_NAME
            ORDER BY CALL_DIRECTION, PERIOD, PARTNER_NAME
        ";
    }


    public function partnerKpi(Request $request)
    {
        ini_set('memory_limit', '512M');
        if (!session('id')) return view('index');

        // Période par défaut : semaine précédente
        $start = $request->input('start_period')
            ? Carbon::parse($request->input('start_period'))->toDateString()
            : now()->subWeek()->startOfWeek()->toDateString();

        $end = $request->input('end_period')
            ? Carbon::parse($request->input('end_period'))->toDateString()
            : now()->subWeek()->endOfWeek()->toDateString();

        // Requête brute SQL
        $sql = "
        SELECT call_type,
            CONCAT(MIN(event_date), ' - ', MAX(event_date)) AS dates_range,
            CONCAT(YEAR(event_date), '-W', LPAD(WEEK(event_date, 3), 2, '0')) AS call_week,
            partner_name,
            SUM(attempt) AS attempt,
            CONCAT(ROUND((SUM(completed)/SUM(attempt))*100,2), '%') AS NER,
            CONCAT(ROUND((SUM(answered)/SUM(attempt))*100,2), '%') AS ASR,
            IF(SUM(minutes)=0,0,ROUND((SUM(minutes)*60)/SUM(answered))) AS ACD_SEC
        FROM COMPLETION_STAT
        WHERE event_date BETWEEN :start AND :end
            AND partner_name NOT LIKE 'Not Available'
        GROUP BY call_type, call_week, partner_name
        ORDER BY call_week DESC
    ";

        $data = DB::connection('inter_traffic')->select($sql, [
            'start' => $start,
            'end' => $end,
        ]);

        // Pagination manuelle
        $page = request('page', 1);
        $perPage = 100;
        $total = count($data);
        $items = array_slice($data, ($page - 1) * $perPage, $perPage);
        $paginator = new \Illuminate\Pagination\LengthAwarePaginator($items, $total, $perPage, $page, [
            'path' => request()->url(),
            'query' => request()->query(),
        ]);

        return view('billing.pkpi', [
            'data' => $paginator,
            'filters' => compact('start', 'end')
        ]);
    }



    public function billing(Request $request)
    {
        ini_set('memory_limit', '512M');

        if (!session('id')) {
            return view('index');
        }

        $query = DB::connection('inter_traffic')->table('BILLING_STAT');

        // 🔍 Appliquer les filtres
        if ($request->filled('direction')) {
            $query->where('direction', $request->direction);
        }

        if ($request->filled('operator')) {
            $query->where('carrier_name', $request->operator);
        }

        if ($request->filled('start_period')) {
            $start = Carbon::parse($request->start_period)->startOfMonth();
            $query->where('period', '>=', $start);
        }

        if ($request->filled('end_period')) {
            $end = Carbon::parse($request->end_period)->endOfMonth();
            $query->where('period', '<=', $end);
        }

        // ✅ Obtenir toutes les données (charge et revenue)
        $rawData = $query->select(
            'direction',
            'carrier_name',
            DB::raw('SUM(minutes) as minutes'),
            DB::raw('SUM(amount_cfa) as amount_cfa')
        )
            ->groupBy('direction', 'carrier_name')
            ->get();

        // ✅ Transformer les données en tableau dynamique [charge/revenue par opérateur]
        $groupedData = [];
        foreach ($rawData as $row) {
            $operator = $row->carrier_name;
            $dir = strtolower($row->direction); // charge ou revenue

            if (!isset($groupedData[$operator])) {
                $groupedData[$operator] = [
                    'carrier_name' => $operator,
                    'charge_minutes' => 0,
                    'charge_amount' => 0,
                    'revenue_minutes' => 0,
                    'revenue_amount' => 0,
                ];
            }

            if ($dir === 'charge') {
                $groupedData[$operator]['charge_minutes'] = $row->minutes;
                $groupedData[$operator]['charge_amount'] = $row->amount_cfa;
            } elseif ($dir === 'revenue') {
                $groupedData[$operator]['revenue_minutes'] = $row->minutes;
                $groupedData[$operator]['revenue_amount'] = $row->amount_cfa;
            }
        }

        // ✅ Calculer les totaux
        $totals = [
            'charge_minutes' => 0,
            'charge_amount' => 0,
            'revenue_minutes' => 0,
            'revenue_amount' => 0,
        ];

        foreach ($groupedData as $row) {
            $totals['charge_minutes'] += $row['charge_minutes'];
            $totals['charge_amount'] += $row['charge_amount'];
            $totals['revenue_minutes'] += $row['revenue_minutes'];
            $totals['revenue_amount'] += $row['revenue_amount'];
        }

        // ✅ Opérateurs disponibles pour le filtre
        $allOperators = DB::connection('inter_traffic')
            ->table('BILLING_STAT')
            ->distinct()
            ->pluck('carrier_name')
            ->sort()
            ->values();

        return view('billing.billing', [
            'data' => array_values($groupedData), // ✅ plus besoin de paginate ici
            'totals' => $totals,
            'operators' => $allOperators,
            'filters' => $request->all(), // pour réutiliser dans la vue
        ]);
    }




    public function roaming()
    {
        //dd(session('id'));
        if (session('id') != null) {

            return view('roaming.roaming');
        }

        return view('index');
    }

    public function roaming2(Request $request)
    {

        if (session('id') != null) {

            /*      $daily_trend_incoming = DB::connection('mysql_remote')
            ->table('live_roaming_trend')
            ->selectRaw('*')
            ->where('direction', '=', 'Incoming')
            ->orderBy('start_hour', 'ASC')
            ->get();

        $daily_trend_incoming_MAX = DB::connection('mysql_remote')
            ->table('live_roaming_trend')
            ->where('direction', '=', 'Incoming')
            ->max('duration_min');

        $daily_trend_incoming_MIN = DB::connection('mysql_remote')
            ->table('live_roaming_trend')
            ->where('direction', '=', 'Incoming')
            ->min('duration_min');

        $daily_trend_outgoing = DB::connection('mysql_remote')
            ->table('live_roaming_trend')
            ->selectRaw('*')
            ->where('direction', '=', 'Outgoing')
            ->orderBy('start_hour', 'ASC')
            ->get();


            */
            // dd($daily_trend_outgoing);

            $daily_trend_incoming = DB::connection('inter_traffic')
                ->table('live_roaming_trend')
                ->where('direction', 'Incoming')
                ->orderBy('start_hour', 'ASC')
                ->get();


            $daily_trend_incoming_MAX = DB::connection('inter_traffic')
                ->table('live_roaming_trend')
                ->where('direction', '=', 'Incoming')
                ->max('duration_min');

            $daily_trend_incoming_MIN = DB::connection('inter_traffic')
                ->table('live_roaming_trend')
                ->where('direction', '=', 'Incoming')
                ->min('duration_min');

            $daily_trend_outgoing = DB::connection('inter_traffic')
                ->table('live_roaming_trend')
                ->selectRaw('*')
                ->where('direction', '=', 'Outgoing')
                ->orderBy('start_hour', 'ASC')
                ->get();

            return view('roaming.roaming', compact('daily_trend_incoming', 'daily_trend_outgoing', 'daily_trend_incoming_MIN', 'daily_trend_incoming_MAX'))->render();
        }
        return view('index');
    }
    public function add_credit()
    {
        //dd('ok');
        if (session('id') != null) {
        $rcredits = Rcredit::orderBy('date', 'DESC')->get();

        //dd( $rcredits);
        $userType = null;
        try {
            $userType = getUserType()->type_user ?? null;
        } catch (\Exception $e) {
            $userType = null;
        }

        if ($userType === 3) {
            return view('BI.add_credit_admin', compact('rcredits'));
        }

        return view('BI.add_credit', compact('rcredits'));
        }
        return view('index');
    }

    public function add_roaming_credit(Request $request)
    {
        //dd('ok');
        if (session('id') != null) {
        $request->validate([
            'amount' => 'required|numeric|between:0,99999999999999999999.99',
            'date' => 'required|date|unique:rcredit,date',
        ], [
            'date.unique' => 'Un crédit journalier avec cette date existe déjà.',
        ]);

        $data = $request->only(['amount', 'date']);

        try {


            Rcredit::create($data);
            Journal::create([
                'action' => "Ajout du crédit journalier " . $data['amount'],
                'user_id' => session('id'),
            ]);
            return redirect()->back()->with('flash_message_success', 'Crédit ajouté avec succès.');
        } catch (\Exception $e) {
            return redirect()->back()->with('flash_message_error', 'Erreur lors de l\'ajout du crédit : ' . $e->getMessage());
        }
        }
        return redirect('/')->with('error', 'Accès non autorisé');
    }

    public function update_credit(Request $request)
    {
        //dd('ok');
        if (session('id') != null) {
        $request->validate([
            'amount' => 'required|numeric|between:0,99999999999999999999.99',

        ]);

        $data = $request->only(['amount', 'id']);



        rcredit::where('id', $data['id'])->update(['amount' => $data['amount']]);

        Journal::create([
            'action' => "Modification du crédit journalier " . $data['amount'],
            'user_id' => session('id'),
        ]);

        return redirect()->back()->with('flash_message_success', 'Crédit mis à jour avec succès.');
        }
        return redirect('/')->with('error', 'Accès non autorisé');
    }


    public function import(Request $request)
    {
        //dd('ok');
        if (session('id') != null) {
        $request->validate([
            'file' => 'required|file|mimes:xlsx,csv,xls'
        ]);

        Excel::import(new UsersImport, $request->file('file'));

        return redirect()->back()->with('success', 'Fichier importé avec succès.');
        }
        return redirect('/')->with('error', 'Accès non autorisé');
    }

    public function interco_details(Request $request)
    {
        if (session('id') != null) {

            $reports = DB::connection('inter_traffic')
                ->table('BI_STAT')
                ->selectRaw("
                direction,
                start_date,
                SUM(minutes) AS total_minutes,
                SUM(amount_cfa) AS total_amount_XOF,
                SUM(roaming_minutes) AS roaming_minutes,
                SUM(roaming_amount_cfa) AS roaming_amount_XOF
            ")
                ->where('direction', 'like', 'revenue')
                ->groupBy('direction', 'start_date')
                ->orderBy('direction')
                ->orderBy('start_date')
                ->get();

            $userType = null;
            try {
                $userType = getUserType()->type_user ?? null;
            } catch (\Exception $e) {
                $userType = null;
            }

            if ($userType === 3) {
                return view('BI.interco_details_admin', compact('reports'))->render();
            }

            return view('BI.interco_details', compact('reports'))->render();
        }
        return view('index');
    }



    public function journaux(Request $request)
    {
        //dd('ok');
        if (session('id') != null) {
        $id = session('id');
        $journaux = Journal::orderBy("created_at", 'DESC')->get();
        return view('logs', compact('journaux'));
        }
        return view('index');
    }

    public function logout(Request $request)
    {
        $id = session('id');
        if ($id != null) {
            Journal::create([
                'action' => "Déconnexion de la plateforme",
                'user_id' => $id,
            ]);
        }
        $locale = app()->getLocale();
        Session::flush();
        Session::put('locale', $locale);
        return redirect('/');
    }
}
