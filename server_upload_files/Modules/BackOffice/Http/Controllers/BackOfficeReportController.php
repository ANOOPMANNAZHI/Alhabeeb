<?php

namespace Modules\BackOffice\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Modules\Sales\Entities\Tenant;
use Modules\Masters\Entities\Building;
use Modules\Masters\Entities\employee;
use Modules\Masters\Entities\Unit;
use Modules\Masters\Entities\BuildingType;
use Modules\Masters\Entities\Location;
use Modules\Masters\Entities\ManagementType;
use Modules\BackOffice\Entities\AccountCodes;
use Modules\Masters\Entities\Vendor;
use Modules\Sales\Entities\LandlordContract;
use Auth;
use DB;
use PDF;
use config;
use JasperPHP;
use Modules\BackOffice\Exports\MonthlyTenancyReportExport;
use Modules\BackOffice\Exports\TenancyDetailsReportExport;
use Modules\BackOffice\Exports\MeraRentReceiptReportExport;
use Modules\BackOffice\Exports\TenantReceivableV2Export;
use Modules\BackOffice\Exports\LegalReceivableV2Export;
use Modules\BackOffice\Exports\TenantAgingExport;
use Modules\BackOffice\Services\TenantAgingCalculator;
use Modules\BackOffice\Services\RentDues;
use Modules\BackOffice\Services\ReceivableReportRows;
use Modules\BackOffice\Exports\NormalManagementV2Export;
use Modules\BackOffice\Exports\NormalManagementMonthSheet;
use Modules\BackOffice\Exports\NormalManagementConsolidateSheet;
use Modules\BackOffice\Exports\ExpenseDetailsV2Export;
use Modules\BackOffice\Exports\DepositRentReportV2Export;
use Carbon\Carbon;
use ZipArchive;

class BackOfficeReportController extends Controller
{
    /**
     * Display a listing of the resource.
     * @return Response
     */
    public function index()
    {
      return view('backoffice::index');
    }

    /**
     * Show the form for creating a new resource.
     * @return Response
     */
    public function create()
    {
      return view('backoffice::create');
    }

    /**
     * Store a newly created resource in storage.
     * @param Request $request
     * @return Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Show the specified resource.
     * @param int $id
     * @return Response
     */
    public function show($id)
    {
      return view('backoffice::show');
    }

    /**
     * Show the form for editing the specified resource.
     * @param int $id
     * @return Response
     */
    public function edit($id)
    {
      return view('backoffice::edit');
    }

    /**
     * Update the specified resource in storage.
     * @param Request $request
     * @param int $id
     * @return Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     * @param int $id
     * @return Response
     */
    public function destroy($id)
    {
        //
    }
    /*
    *
    *New Tenant For period starts
    *
    */
    public function showTenantContractReport(){
		//$domain=  $_SERVER['HTTP_HOST'];
     // dd($domain);
      return view('backoffice::reports.tenant_contract_report');
    } 
    public function tenantContractReportPdf(Request $request){
     $db = config('report.database');
     $username = Auth::user()->username;
     $Date1 =  $request['start_date'];
     $Date2 =  $request['end_date'];
    // $logo = 'public/img/logo-1.png';
	 $logo = getLogoPath();
     $jasper = new JasperPHP;
     //dd($end_date);
     if(isset($request->download_type)){

      if($request->download_type == 'pdf'){

// Compile a JRXML to Jasper
/*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/new_tenant_for_period.jrxml'))->execute();
print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
$r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/new_tenant_for_period.jrxml'),false,array('pdf'),array("username" => $username,"Date1" => $Date1,"Date2" => $Date2,"logo" => $logo),$db)->execute();

//$file= base_path(). "/vendor/cossou/jasperphp/examples/new_tenant_for_period.pdf";
//return response()->file($file); 

$file= getReportUrl()."vendor/cossou/jasperphp/examples/new_tenant_for_period.pdf";
       // dd($file);
return redirect()->away($file);
print_r($r);  
}else{
// Compile a JRXML to Jasper
/*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/new_tenant_for_period_excel.jrxml'))->execute();
print_r($a);*/ 
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
$r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/new_tenant_for_period_excel.jrxml'),false,array('xlsx'),array("username" => $username,"Date1" => $Date1,"Date2" => $Date2,"logo" => $logo),$db)->execute();

$file1= getReportUrl()."vendor/cossou/jasperphp/examples/new_tenant_for_period_excel.xlsx";
    return redirect()->away($file1);  
print_r($r); 
} 
} 
}

 /*
    *
    *New Tenant For period ends
    *
    */
 /*
 *
 *Corporate Tenant starts
 *
 */
 public function showCorporateTenantReport(){
  return view('backoffice::reports.corporate_tenant');
} 
public function tenantReportAutocompleteCode(Request $request){
  $key = $request->term;

  $tenant =   Tenant::active()
  ->whereHas('tenantContracts', function ($query)use($request) {
    $query->where('tenant_contract_status',1);
  })->where('tenant_name', 'ILIKE', '%'.$key.'%')
  ->select('id AS ids',DB::raw("CONCAT(tenant_name) as value"))
  ->get();
  return $tenant ;
}
public function tenantCodeReportAutocompleteCode(Request $request){
  $key = $request->term;

  $tenant =   Tenant::active()
  ->whereHas('tenantContracts', function ($query)use($request) {
    $query->where('tenant_contract_status',1);
  })->where('tenant_code', 'ILIKE', '%'.$key.'%')
  ->select('id AS ids',DB::raw("CONCAT(tenant_code) as value"))
  ->get();
  return $tenant ;
}
public function corporateTenantReportPdf(Request $request){
 $db = config('report.database');
 $username = Auth::user()->username;
 $tenant_name =  $request['tenant_name'];
 $tenant_code =  $request['tenant_code'];
 $logo = getLogoPath();
 $jasper = new JasperPHP;
     //dd($tenant_code);

 if(isset($request->download_type)){

  if($request->download_type == 'pdf'){

// Compile a JRXML to Jasper
    /*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/corporate_tenant_municipal_flats.jrxml'))->execute();
    print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
    $r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/corporate_tenant_municipal_flats.jrxml'),false,array('pdf'),array("tenant_name" => $tenant_name,"tenant_code" => $tenant_code,"username" => $username,"logo" => $logo),$db)->execute();

    //$file= base_path(). "/vendor/cossou/jasperphp/examples/corporate_tenant_municipal_flats.pdf";
    //return response()->file($file); 
	
	$file= getReportUrl()."vendor/cossou/jasperphp/examples/corporate_tenant_municipal_flats.pdf";
       // dd($file);
return redirect()->away($file);
    print_r($r); 
  }
  else{
// Compile a JRXML to Jasper
    /*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/corporate_tenant_municipal_flats_excel.jrxml'))->execute();
    print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
    $r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/corporate_tenant_municipal_flats_excel.jrxml'),false,array('xlsx'),array("tenant_name" => $tenant_name,"tenant_code" => $tenant_code,"username" => $username,"logo" => $logo),$db)->execute();




    $file1= getReportUrl()."vendor/cossou/jasperphp/examples/corporate_tenant_municipal_flats_excel.xlsx";
    return redirect()->away($file1);
   // print_r($r); 
  } 
}  
}
/*
 *
 *Corporate Tenant ends
 *
 */

/*
 *
 *Report on Contract Expiry starts
 *
 */
public function showTenantContractExpiryReport(){
  return view('backoffice::reports.tenant_contract_expiry');
}
public function tenantContractExpiryReportPdf(Request $request){
 $db = config('report.database');
 $user = Auth::user()->username;
 $Date1 =  $request['start_date'];
 $Date2 =  $request['end_date'];
 $building_name =  $request['building_name'];
 $are_name =  $request['are'];
 $logo = getLogoPath();
 $jasper = new JasperPHP;
     //dd($tenant_code);

 if(isset($request->download_type)){

  if($request->download_type == 'pdf'){

    if(!empty($Date1) && !empty($Date2) && empty($are_name) && empty($building_name)){ //Mandotory
          // Compile a JRXML to Jasper
      /*  $a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/contract_expiry_date.jrxml'))->execute();
       print_r($a);*/
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
       $r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/contract_expiry_date.jrxml'),false,array('pdf'),array("user" => $user,"Date1" => $Date1,"Date2" => $Date2,"are_name" => $are_name,"building_name" => $building_name,"logo" => $logo),$db)->execute();

       $file= getReportUrl()."vendor/cossou/jasperphp/examples/contract_expiry_date.pdf";
       return redirect()->away($file);

       print_r($r);
     }else{
          // Compile a JRXML to Jasper
       /* $a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/contract_expiry_compo.jrxml'))->execute();
       print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
       $r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/contract_expiry_compo.jrxml'),false,array('pdf'),array("user" => $user,"Date1" => $Date1,"Date2" => $Date2,"are_name" => $are_name,"building_name" => $building_name,"logo" => $logo),$db)->execute();

       $file= getReportUrl(). "vendor/cossou/jasperphp/examples/contract_expiry_compo.pdf";
       return redirect()->away($file);
       print_r($r);
     }  
   }
   else{
      if(!empty($Date1) && !empty($Date2) && empty($are_name) && empty($building_name)){ //Mandotory
       // Compile a JRXML to Jasper
    /*  $a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/contract_expiry_excel_date.jrxml'))->execute();
     print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
     $r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/contract_expiry_excel_date.jrxml'),false,array('xlsx'),array("user" => $user,"Date1" => $Date1,"Date2" => $Date2,"are_name" => $are_name,"building_name" => $building_name,"logo" => $logo),$db)->execute();

     $file1= getReportUrl()."vendor/cossou/jasperphp/examples/contract_expiry_excel_date.xlsx";

     
     return redirect()->away($file1);
}else{ //Mandotory
       // Compile a JRXML to Jasper
      /*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/contract_expiry_excel_combo.jrxml'))->execute();
     print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
     $r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/contract_expiry_excel_combo.jrxml'),false,array('xlsx'),array("user" => $user,"Date1" => $Date1,"Date2" => $Date2,"are_name" => $are_name,"building_name" => $building_name,"logo" => $logo),$db)->execute();

     $file1= getReportUrl()."vendor/cossou/jasperphp/examples/contract_expiry_excel_combo.xlsx";

     
     return redirect()->away($file1);
   }
 }
}
}


public function buildingNameReportAutocompleteCode(Request $request){
  $key = $request->term;

  $building =   Building::active()
  ->whereHas('tenantContract', function ($query)use($request) {
    $query->where('tenant_contract_status',1);
  })->where('building_name', 'ILIKE', '%'.$key.'%')
  ->select('id AS ids',DB::raw("CONCAT(building_name) as value"))
  ->get();
  return $building ;
}
public function areReportAutocompleteCode(Request $request){
  $key = $request->term;
  $employee = employee::whereHas('user', function ($query) use ($request){
    $query->active()->whereHas('Are', function ($query) use ($request){
      $query->whereHas('buildingNamesExist');
    });
  })->where('employee_name', 'ILIKE', '%'.$key.'%')
  ->select('id AS ids',DB::raw("CONCAT(employee_name) as value"))
  ->get();
  return $employee ;

}
/*
 *
 *Report on Contract Expiry ends
 *
 */

 /*
 *
 *Tenant Contract Renewal Status Report starts
 *
 */
 public function showTenantContractRenewalReport(){
  return view('backoffice::reports.tenant_contract_renewal_report');
}
public function tenantContractRenewalReportPdf(Request $request){
 $db = config('report.database');
 $user = Auth::user()->username;
 $Date1 =  $request['start_date'];
 $Date2 =  $request['end_date'];
 $logo = getLogoPath();
 $jasper = new JasperPHP;
     //dd($logo);

 // print_r($Date1);exit();

 if(isset($request->download_type)){

  if($request->download_type == 'pdf'){

// Compile a JRXML to Jasper
$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/tenant_contract_renewal_status.jrxml'))->execute();
var_dump($a);
// print_r($a); 
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
$r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/tenant_contract_renewal_status.jrxml'),false,array('pdf'),array("user" => $user,"Date1" => $Date1,"Date2" => $Date2,"logo" => $logo),$db)->execute();

$file= getReportUrl()."vendor/cossou/jasperphp/examples/tenant_contract_renewal_status.pdf";
return redirect()->away($file);
print_r($r);    
}else{
// Compile a JRXML to Jasper
/*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/tenant_contract_renewal_status_excel.jrxml'))->execute();
print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
$r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/tenant_contract_renewal_status_excel.jrxml'),false,array('xlsx'),array("user" => $user,"Date1" => $Date1,"Date2" => $Date2,"logo" => $logo),$db)->execute();

$file1= getReportUrl()."vendor/cossou/jasperphp/examples/tenant_contract_renewal_status_excel.xlsx";
return redirect()->away($file1);
}
}
}

 /*
 *
 *Tenant Contract Renewal Status Report ends
 *
 */

 /*
 *
 *Early Termination Report starts
 *
 */
 public function showEarlyTerminationReport(){
  return view('backoffice::reports.tenant_early_termination_report');
}
public function tenantEarlyTerminationReportPdf(Request $request){
 $db = config('report.database');
 $user = Auth::user()->username;
 $Date1 =  $request['start_date'];
 $Date2 =  $request['end_date'];
 $logo = getLogoPath();
 $jasper = new JasperPHP;
     //dd($tenant_code);
 if(isset($request->download_type)){

  if($request->download_type == 'pdf'){

// Compile a JRXML to Jasper
/*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/early_termination.jrxml'))->execute();
print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
$r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/early_termination.jrxml'),false,array('pdf'),array("user" => $user,"Date1" => $Date1,"Date2" => $Date2,"logo" => $logo),$db)->execute();

//$file= base_path(). "/vendor/cossou/jasperphp/examples/early_termination.pdf";
//return response()->file($file); 

$file= getReportUrl()."vendor/cossou/jasperphp/examples/early_termination.pdf";
       // dd($file);
return redirect()->away($file);
print_r($r); 
}else{
/*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/early_termination_excel.jrxml'))->execute();
print_r($a);*/ 
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
$r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/early_termination_excel.jrxml'),false,array('xlsx'),array("user" => $user,"Date1" => $Date1,"Date2" => $Date2,"logo" => $logo),$db)->execute();


$file1= getReportUrl()."vendor/cossou/jasperphp/examples/early_termination_excel.xlsx";


return redirect()->away($file1);


print_r($r); 
} 
}  
}
 /*
 *
 *Early Termination Report ends
 *
 */

 /*
 *
 * Termination Report starts
 *
 */
 public function showTerminationReport(){
  return view('backoffice::reports.termination_report');
}
public function tenantTerminationReportPdf(Request $request){
 $db = config('report.database');
 $user = Auth::user()->username;
 $Date1 =  $request['start_date'];
 $Date2 =  $request['end_date'];
 $logo = getLogoPath();
 $jasper = new JasperPHP;
     //dd($tenant_code);
 if(isset($request->download_type)){

  if($request->download_type == 'pdf'){
// Compile a JRXML to Jasper
/*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/termination.jrxml'))->execute();
print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
$r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/termination.jrxml'),false,array('pdf'),array("user" => $user,"Date1" => $Date1,"Date2" => $Date2,"logo" => $logo),$db)->execute();



$file= getReportUrl()."vendor/cossou/jasperphp/examples/termination.pdf";
return redirect()->away($file);
 //print_r($r);  
}else{
// Compile a JRXML to Jasper
/*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/termination_excel.jrxml'))->execute();
print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
$r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/termination_excel.jrxml'),false,array('xlsx'),array("user" => $user,"Date1" => $Date1,"Date2" => $Date2,"logo" => $logo),$db)->execute();

$file1= getReportUrl()."vendor/cossou/jasperphp/examples/termination_excel.xlsx";


return redirect()->away($file1);

}
}
}
 /*
 *
 * Termination Report ends
 *
 */

 /*
 *
 * Termination Report starts
 *
 */
 /*
 * A login whose only role is sales_person sees only its own contracts
 * (same rule as SalesEnquiry::scopeSalesPerson). Returns that employee id, or null.
 */
 private function ownSalesEmployeeId(){
  $authUser = Auth::user();
  if (count($authUser->roles) == 1 && $authUser->hasRole('sales_person')) {
    return $authUser->user_type_id;
  }
  return null;
 }
 public function showEmployeeTenantContractReport(){
  $ownEmployeeId = $this->ownSalesEmployeeId();
  $employeeList     = Employee::active()->whereHas('user',function ($query){
    $query->role(['sales_person','sales_coordinator']);
  })->when($ownEmployeeId, function ($query) use ($ownEmployeeId){
    $query->where('id', $ownEmployeeId);
  })->orderBy('id', 'DESC')->get();
  return view('backoffice::reports.employee_tenant_contract_report',compact('employeeList','ownEmployeeId'));
}
public function employeeTenantContractReportPdf(Request $request){
    $user = Auth::user()->username;
    $startDate = $request['start_date'];
    $endDate = $request['end_date'];
    $employee_id = $request['tenant_marketing_executive'];
    // a sales person cannot pick (or post) another employee
    if ($ownEmployeeId = $this->ownSalesEmployeeId()) {
        $employee_id = $ownEmployeeId;
    }
    $employeeName = '';

    if (!empty($employee_id)) {
        $employeeName = Employee::where('id', $employee_id)->first()->employee_name;
    }

    $logoPath = public_path('img/logo_pdf.jpg');
    $logo = 'data:image/jpeg;base64,' . base64_encode(file_get_contents($logoPath));

    // Query matching the Jasper report SQL
    $query = "
        SELECT DISTINCT vt.id, vt.building_name, b.building_no, u.unit_no, vt.tenant_name,
            vt.tenant_contract_start_date AS startdate,
            vt.tenant_contract_valid_to_date AS enddate,
            vt.tenant_contract_rent,
            vt.tenant_contract_duration,
            vt.employee_name,
            Deposit_Amt(vt.id) AS deposit_amt,
            COALESCE(c.nofpdc, 0) AS nofpdc,
            (EXTRACT(YEAR FROM AGE(vt.tenant_contract_valid_to_date, vt.tenant_contract_start_date)) * 12
             + EXTRACT(MONTH FROM AGE(vt.tenant_contract_valid_to_date, vt.tenant_contract_start_date)) + 1)::integer AS contract_period_months,
            COALESCE(mt.management_types_name, '-') AS management_type
        FROM view_tenant_stage vt
        LEFT JOIN tenant_contracts tc ON tc.tenant_contract_no = vt.tenant_contract_no
        LEFT JOIN buildings b ON b.building_name = vt.building_name
        LEFT JOIN units u ON u.unit_code = vt.unit_code
        LEFT JOIN management_types mt ON mt.id = b.management_id
        LEFT JOIN (
            SELECT vt.id AS contractid, COUNT(p.tenant_contract_id) AS nofpdc
            FROM pdc p
            LEFT JOIN tenant_contracts vt ON vt.id = p.tenant_contract_id
            GROUP BY vt.id
        ) c ON vt.id = c.contractid
        WHERE vt.work_flow_processes_code = '108'
          AND vt.sale_work_flow_processes_code = '108'
          AND vt.sales_enquiry_direct_contract = '1'
          AND vt.status = '1'
          AND vt.tenant_contract_start_date BETWEEN ? AND ?
    ";

    $params = [$startDate, $endDate];

    if (!empty($employeeName)) {
        $query .= " AND vt.employee_name = ?";
        $params[] = $employeeName;
    }

    $query .= " ORDER BY vt.building_name, u.unit_no";

    $contracts = collect(DB::select($query, $params));
    $groupedContracts = $contracts->groupBy('employee_name');

    $data = compact('groupedContracts', 'user', 'logo', 'startDate', 'endDate', 'employeeName');

    if ($request->download_type == 'pdf') {
        $pdf = \PDF::loadView('backoffice::Reports.employee_tenant_contract_report_pdf', $data)
                  ->setPaper('a4', 'landscape');
        return $pdf->download('employee_tenant_contract_report.pdf');
    } else {
        // a real .xlsx; sending the HTML table with an .xlsx name made Excel refuse the file
        return \Excel::download(new \Modules\BackOffice\Exports\EmployeeTenantContractReportExport($data), 'employee_tenant_contract_report.xlsx');
    }
}
 /*
 *
 * Termination Report ends
 *
 */

 /*
 *
 * Report on Deposit for rent / E,W starts
 *
 */
public function showDepositRentReport(){
  // Same rule as showDepositRentReportV2: any building with a deposit receipt
  // on any contract, not only on currently-active contracts.
  $buildings =   Building::active()
  ->whereIn('id', function ($query) {
    $query->select('un.building_id')
      ->from('receipts_generation as rg')
      ->join('tenant_contracts as tc', 'tc.id', '=', 'rg.tenant_contract_id')
      ->join('units as un', 'un.id', '=', 'tc.unit_id')
      ->where('rg.receipts_generation_type', 2)
      ->whereNotNull('un.building_id');
  })->orderBy('building_name','asc')->get();
  return view('backoffice::reports.deposit_rent_report',compact('buildings'));
}
public function depositRentReportPdf(Request $request){
 $db = config('report.database');
 $username = Auth::user()->username;
 $Date1 =  $request['start_date'];
 $Date2 =  $request['end_date'];
 $building =  $request['building_name'];
 if(!empty($building)){
  $building_name = Building::where('id',$building)->first()->building_name;
}
else{
  $building_name = '';
}
$logo = getLogoPath();
$jasper = new JasperPHP;
     //dd($tenant_code);
if(isset($request->download_type)){

  if($request->download_type == 'pdf'){

    if(!empty($Date1) && !empty($Date2) && empty($building_name)){ //Mandotory

// Compile a JRXML to Jasper
   /* $a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/rent_ew_deposit_amt.jrxml'))->execute();
   print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
   $r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/rent_ew_deposit_amt.jrxml'),false,array('pdf'),array("username" => $username,"Date1" => $Date1,"Date2" => $Date2,"building_name" => $building_name,"logo" => $logo),$db)->execute();

   $file= getReportUrl()."vendor/cossou/jasperphp/examples/rent_ew_deposit_amt.pdf";
   return redirect()->away($file);  
   print_r($r);
 }else{
    // Compile a JRXML to Jasper
    /*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/rent_ew_deposit_amt_comp.jrxml'))->execute();
   print_r($a);*/
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
   $r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/rent_ew_deposit_amt_comp.jrxml'),false,array('pdf'),array("username" => $username,"Date1" => $Date1,"Date2" => $Date2,"building_name" => $building_name,"logo" => $logo),$db)->execute();

   $file= getReportUrl()."vendor/cossou/jasperphp/examples/rent_ew_deposit_amt_comp.pdf";
   return redirect()->away($file);  
   print_r($r);
 }  
}else{

  if(!empty($Date1) && !empty($Date2) && empty($building_name)){ //Mandotory
// Compile a JRXML to Jasper
  /*  $a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/rent_ew_deposit_amt_excel.jrxml'))->execute();
    print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
  $r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/rent_ew_deposit_amt_excel.jrxml'),false,array('xlsx'),array("username" => $username,"Date1" => $Date1,"Date2" => $Date2,"building_name" => $building_name,"logo" => $logo),$db)->execute();

  $file1= getReportUrl()."vendor/cossou/jasperphp/examples/rent_ew_deposit_amt_excel.xlsx";


  return redirect()->away($file1);
}else{
  // Compile a JRXML to Jasper
  /*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/rent_ew_deposit_amt_excel_compo.jrxml'))->execute();
  print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
  $r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/rent_ew_deposit_amt_excel_compo.jrxml'),false,array('xlsx'),array("username" => $username,"Date1" => $Date1,"Date2" => $Date2,"building_name" => $building_name,"logo" => $logo),$db)->execute();

  $file1= getReportUrl()."vendor/cossou/jasperphp/examples/rent_ew_deposit_amt_excel_compo.xlsx";


  return redirect()->away($file1);
}

}
}
}



public function buildingsCodeReportAutocompleteCode(Request $request){
  $key = $request->term;

  $building =   Building::active()
  ->whereHas('tenantContract', function ($query)use($request) {
    $query->where('tenant_contract_status',1)->whereHas('receiptGenerationList');
  })->where('building_code', 'ILIKE', '%'.$key.'%')
  ->select('id AS ids',DB::raw("CONCAT(building_code) as value"))
  ->get();
  return $building ;
}
 /*
 *
 * Report on Deposit for rent / E,W ends
 *
 */

 /*
 *
 * Report on Deposit for rent / E,W v2 starts (same logic and layout as v1,
 * no JasperPHP/Java dependency - uses \FPDF directly, same technique as
 * Tenant Receivable v2 / Expense Details v2)
 *
 */

public function showDepositRentReportV2(){
  // Any building with a deposit receipt on any of its contracts — the receipt
  // may sit on a contract that has since expired/terminated (e.g. Said Sultan
  // Bldg, whose deposits are all on status-0 contracts), and the report query
  // itself does not filter on contract status.
  $buildings =   Building::active()
  ->whereIn('id', function ($query) {
    $query->select('un.building_id')
      ->from('receipts_generation as rg')
      ->join('tenant_contracts as tc', 'tc.id', '=', 'rg.tenant_contract_id')
      ->join('units as un', 'un.id', '=', 'tc.unit_id')
      ->where('rg.receipts_generation_type', 2)
      ->whereNotNull('un.building_id');
  })->orderBy('building_name','asc')->get();
  return view('backoffice::reports.deposit_rent_report_v2',compact('buildings'));
}

private function depositRentReportV2Query($date1, $date2, $buildingName)
{
  $refundJoin = "
      LEFT JOIN (
        SELECT receipts_generation_id,
               SUM(deposit_refund_amt::numeric) AS refund_amt,
               MAX(deposit_refund_date) AS refund_date,
               STRING_AGG(deposit_refund_no, ', ') AS refund_no
        FROM deposit_refund
        WHERE deleted_at IS NULL
        GROUP BY receipts_generation_id
      ) dr ON dr.receipts_generation_id = rg.id
  ";

  if ($buildingName === '') {
    $sql = "
      SELECT DISTINCT bl.building_name, bl.building_no, un.unit_no, tn.tenant_name,
             CASE WHEN rg.receipts_generation_payment_method = 1 THEN 'cheque'
                  WHEN rg.receipts_generation_payment_method = 2 THEN 'cash' END AS by,
             tc.tenant_contract_no AS agreementno,
             rg.receipts_generation_amt, rg.receipts_generation_receipt_no,
             COALESCE(NULLIF(dr.refund_amt, 0),
               CASE WHEN dr.refund_no IS NOT NULL THEN rg.receipts_generation_amt ELSE 0 END
             ) AS refund_amt, dr.refund_date, dr.refund_no
      FROM tenant_contracts tc
      LEFT JOIN termination tr ON tr.contract_id = tc.id
      LEFT JOIN tenant tn ON tc.tenant_id = tn.id
      LEFT JOIN units un ON tc.unit_id = un.id
      LEFT JOIN buildings bl ON un.building_id = bl.id
      LEFT JOIN receipts_generation rg ON rg.tenant_contract_id = tc.id
      {$refundJoin}
      WHERE rg.receipts_generation_type = '2' AND rg.receipts_generation_status = '3'
        AND (rg.receipts_generation_receipt_date BETWEEN ? AND ?)
      ORDER BY bl.building_name
    ";
    return DB::select($sql, [$date1, $date2]);
  }

  $sql = "
    SELECT DISTINCT bl.building_name, bl.building_no, un.unit_no, tn.tenant_name,
           CASE WHEN rg.receipts_generation_payment_method = 1 THEN 'cheque'
                WHEN rg.receipts_generation_payment_method = 2 THEN 'cash' END AS by,
           tc.tenant_contract_no AS agreementno,
           rg.receipts_generation_amt, rg.receipts_generation_receipt_no,
           COALESCE(NULLIF(dr.refund_amt, 0),
             CASE WHEN dr.refund_no IS NOT NULL THEN rg.receipts_generation_amt ELSE 0 END
           ) AS refund_amt, dr.refund_date, dr.refund_no
    FROM receipts_generation rg
    INNER JOIN tenant_contracts tc ON rg.tenant_contract_id = tc.id
    INNER JOIN tenant tn ON tc.tenant_id = tn.id
    INNER JOIN units un ON tc.unit_id = un.id
    INNER JOIN buildings bl ON un.building_id = bl.id
    {$refundJoin}
    WHERE rg.receipts_generation_type = '2' AND rg.receipts_generation_status = '3'
      AND (rg.receipts_generation_receipt_date BETWEEN ? AND ?)
      AND bl.building_name = ?
    ORDER BY bl.building_name
  ";
  return DB::select($sql, [$date1, $date2, $buildingName]);
}

public function depositRentReportPdfV2(Request $request){
  $username     = Auth::user()->username;
  $date1        = $request['start_date'];
  $date2        = $request['end_date'];
  $buildingId   = $request['building_name'] ?? '';
  $downloadType = $request['download_type'];

  $buildingName = '';
  if (!empty($buildingId)) {
    $building = Building::find($buildingId);
    $buildingName = $building ? $building->building_name : '';
  }

  $rows = $this->depositRentReportV2Query($date1, $date2, $buildingName);

  $data = [
    'rows'         => $rows,
    'date1'        => $date1,
    'date2'        => $date2,
    'username'     => $username,
    'buildingName' => $buildingName,
  ];

  if ($downloadType == 'pdf') {
    ini_set('memory_limit', '256M');
    set_time_limit(300);
    try {
      require_once base_path('vendor/setasign/fpdf/fpdf.php');

      $filename = 'deposit_rent_report_v2_' . $date2 . '.pdf';

      $pdf = new \Modules\BackOffice\Pdf\DepositRentReportV2Pdf('L', 'mm', 'A3');
      $pdf->AliasNbPages();
      $pdf->SetAutoPageBreak(false);
      $pdf->SetMargins(10, 10, 10);

      $marginLeft = 10;
      $pageW      = 420;
      $usableW    = $pageW - 20; // 400
      $pageBreakY = 280; // leave room for the footer on A3 landscape (297mm tall)
      $lineH      = 5.2;
      $headerRowH = 9;
      $bodyRowH   = 8;

      $logoPath = public_path('img/logo_pdf.jpg');

      $drawHeader = function() use ($pdf, $marginLeft, $usableW, $date1, $date2, $buildingName, $username, $logoPath) {
        $pdf->AddPage();

        if (file_exists($logoPath)) {
          $pdf->Image($logoPath, $marginLeft, 8, 32);
        }

        $pdf->SetXY($marginLeft, 10);
        $pdf->SetFont('Arial', 'B', 18);
        $pdf->Cell($usableW, 10, 'Deposit for rent/E&W', 0, 1, 'C');

        $pdf->SetXY($marginLeft, 8);
        $pdf->SetFont('Arial', 'B', 8);
        $pdf->Cell($usableW - 40, 5, '', 0, 0);
        $pdf->Cell(20, 5, 'Report Date :', 0, 0, 'L');
        $pdf->SetFont('Arial', '', 8);
        $pdf->Cell(20, 5, date('d/m/Y H:i'), 0, 1, 'L');

        $pdf->SetXY($marginLeft, 13);
        $pdf->SetFont('Arial', 'B', 8);
        $pdf->Cell($usableW - 40, 5, '', 0, 0);
        $pdf->Cell(20, 5, 'User :', 0, 0, 'L');
        $pdf->SetFont('Arial', '', 8);
        $pdf->Cell(20, 5, $username, 0, 1, 'L');

        $pdf->SetXY($marginLeft, 20);
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell($usableW, 6, 'For the Period ' . date('d/m/Y', strtotime($date1)) . ' to ' . date('d/m/Y', strtotime($date2)), 0, 1, 'C');

        $pdf->SetXY($marginLeft, 27);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(30, 6, 'Building Name :', 0, 0, 'L');
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(0, 6, $buildingName, 0, 1, 'L');

        $pdf->Ln(2);
      };

      $fit = function($text, $w) use ($pdf) {
        $text = (string)$text;
        $max = (int)($w / 1.35);
        return mb_strlen($text) > $max ? mb_substr($text, 0, $max - 1) . '~' : $text;
      };

      $cols = ['Sl' => 12, 'Building' => 58, 'BldgNo' => 24, 'Unit' => 24, 'Tenant' => 58, 'By' => 18, 'AgrmtNo' => 28, 'PaymentNo' => 28, 'Amount' => 24, 'RefundAmount' => 26, 'RefundDate' => 24, 'RefundPaymentNo' => 48, 'NetAmount' => 28];
      $refundCols = ['RefundAmount' => true, 'RefundDate' => true, 'RefundPaymentNo' => true];
      $refundTextColor = [200, 0, 0];

      $drawTableHeader = function() use ($pdf, $marginLeft, $cols, $lineH, $headerRowH) {
        $pdf->SetFillColor(4, 93, 194);
        $pdf->SetTextColor(255, 255, 255);
        $pdf->SetFont('Arial', 'B', 9);
        $labels = ['Sl' => 'Sl No:', 'Building' => 'Building Name', 'BldgNo' => 'Building No.', 'Unit' => 'Unit No.', 'Tenant' => 'Tenant Name', 'By' => 'By', 'AgrmtNo' => 'Agreement No', 'PaymentNo' => 'Payment No', 'Amount' => 'Deposit Amount', 'RefundAmount' => 'Refund Amount', 'RefundDate' => 'Refund Date', 'RefundPaymentNo' => 'Refund Payment No', 'NetAmount' => 'Net Amount'];
        $x = $marginLeft;
        $y = $pdf->GetY();
        $rightAlign = ['Amount' => true, 'RefundAmount' => true, 'NetAmount' => true];
        foreach ($cols as $key => $w) {
          $pdf->Rect($x, $y, $w, $headerRowH, 'F');
          $pdf->SetXY($x + 1, $y + ($headerRowH - $lineH) / 2);
          $pdf->Cell($w - 2, $lineH, $labels[$key], 0, 0, isset($rightAlign[$key]) ? 'R' : 'L');
          $x += $w;
        }
        $pdf->SetXY($marginLeft, $y + $headerRowH);
        $pdf->SetTextColor(0, 0, 0);
      };

      $drawHeader();
      $drawTableHeader();

      $grandTotal = 0;
      $grandRefund = 0;
      $sl = 0;
      $even = false;

      foreach ($rows as $row) {
        $sl++;
        $amount = (float)$row->receipts_generation_amt;
        $refundAmt = (float)($row->refund_amt ?? 0);
        $netAmount = $amount - $refundAmt;
        $grandTotal += $amount;
        $grandRefund += $refundAmt;

        if ($pdf->GetY() + $bodyRowH > $pageBreakY) {
          $drawHeader();
          $drawTableHeader();
        }

        $even = !$even;
        $fill = $even ? [220, 235, 245] : [255, 255, 255];
        $pdf->SetFillColor($fill[0], $fill[1], $fill[2]);
        $pdf->SetFont('Arial', '', 8);

        $x = $marginLeft; $y = $pdf->GetY();
        $vals = [
          'Sl'              => [$sl, 'L'],
          'Building'        => [$fit($row->building_name, $cols['Building']), 'L'],
          'BldgNo'          => [$row->building_no, 'L'],
          'Unit'            => [$row->unit_no, 'L'],
          'Tenant'          => [$fit($row->tenant_name, $cols['Tenant']), 'L'],
          'By'              => [$row->by, 'L'],
          'AgrmtNo'         => [$row->agreementno, 'L'],
          'PaymentNo'       => [$row->receipts_generation_receipt_no, 'L'],
          'Amount'          => [number_format($amount, 2), 'R'],
          'RefundAmount'    => [number_format($refundAmt, 2), 'R'],
          'RefundDate'      => [$row->refund_date ? date('d/m/Y', strtotime($row->refund_date)) : '-', 'L'],
          'RefundPaymentNo' => [$fit($row->refund_no ?: '-', $cols['RefundPaymentNo']), 'L'],
          'NetAmount'       => [number_format($netAmount, 2), 'R'],
        ];
        foreach ($vals as $key => [$val, $align]) {
          $pdf->Rect($x, $y, $cols[$key], $bodyRowH, 'F');
          if (isset($refundCols[$key])) {
            $pdf->SetTextColor($refundTextColor[0], $refundTextColor[1], $refundTextColor[2]);
          }
          $pdf->SetXY($x + 1, $y + ($bodyRowH - $lineH) / 2);
          $pdf->Cell($cols[$key] - 2, $lineH, $val, 0, 0, $align);
          if (isset($refundCols[$key])) {
            $pdf->SetTextColor(0, 0, 0);
          }
          $x += $cols[$key];
        }
        $pdf->SetXY($marginLeft, $y + $bodyRowH);
      }

      if ($pdf->GetY() + $headerRowH > $pageBreakY) {
        $drawHeader();
      }
      $grandNet = $grandTotal - $grandRefund;
      $x = $marginLeft; $y = $pdf->GetY() + 2;
      $w = array_sum($cols);
      $pdf->SetFillColor(4, 93, 194);
      $pdf->SetTextColor(255, 255, 255);
      $pdf->Rect($x, $y, $w, $headerRowH, 'F');
      $pdf->SetFont('Arial', 'B', 10);
      $preAmountW = $cols['Sl'] + $cols['Building'] + $cols['BldgNo'] + $cols['Unit'] + $cols['Tenant'] + $cols['By'] + $cols['AgrmtNo'] + $cols['PaymentNo'];
      $pdf->SetXY($x, $y + ($headerRowH - $lineH) / 2);
      $pdf->Cell($preAmountW - 2, $lineH, 'Total:', 0, 0, 'R');
      $pdf->SetXY($x + $preAmountW, $y + ($headerRowH - $lineH) / 2);
      $pdf->Cell($cols['Amount'] - 2, $lineH, number_format($grandTotal, 2), 0, 0, 'R');
      $pdf->SetXY($x + $preAmountW + $cols['Amount'], $y + ($headerRowH - $lineH) / 2);
      $pdf->Cell($cols['RefundAmount'] - 2, $lineH, number_format($grandRefund, 2), 0, 0, 'R');
      $pdf->SetXY($x + $preAmountW + $cols['Amount'] + $cols['RefundAmount'] + $cols['RefundDate'] + $cols['RefundPaymentNo'], $y + ($headerRowH - $lineH) / 2);
      $pdf->Cell($cols['NetAmount'] - 2, $lineH, number_format($grandNet, 2), 0, 0, 'R');
      $pdf->SetTextColor(0, 0, 0);

      $content = $pdf->Output('S');
      return response($content, 200, [
        'Content-Type'        => 'application/pdf',
        'Content-Disposition' => 'attachment; filename="' . $filename . '"',
      ]);
    } catch (\Throwable $e) {
      return response('PDF Error: ' . $e->getMessage(), 500);
    }
  } else {
    $filename = 'deposit_rent_report_v2_' . $date2 . '.xlsx';
    return \Excel::download(
      new DepositRentReportV2Export($data),
      $filename
    );
  }
}

/*
 *
 * Report on Deposit for rent / E,W v2 ends
 *
 */

 /*
 *
 * Rent Receipt starts
 *
 */
  public function showRentReceiptReport(){
   $buildings =  $building =   Building::active()
  ->where('building_name', 'NOT ILIKE', '%-MERA')
  ->whereHas('tenantContract', function ($query){
    $query->where('tenant_contract_status',1);
  })->orderBy('building_name','asc')
  ->get();
  $managementTypes = \Modules\Masters\Entities\ManagementType::active()->get();
  return view('backoffice::reports.rent_receipt_report',compact('buildings','managementTypes'));
}

public function rentReceiptReportPdf(Request $request){
 $db = config('report.database');
 $username = Auth::user()->username;
 $Date1 =  $request['start_date'];
 $Date2 =  $request['end_date'];
 $building =  $request['building_name'];
 if(!empty($building)){
  $building_name = Building::where('id',$building)->first()->building_name;
}
else{
  $building_name = '';
}
 $building_code =  isset($request->building_code) ? $request->building_code : null;
 $management_type =  isset($request->management_type) ? $request->management_type : '';
 $logo = getLogoPath();
 $jasper = new JasperPHP;
     //dd($tenant_code);
 if(isset($request->download_type)){

  if($request->download_type == 'pdf'){
    if(!empty($Date1) && !empty($Date2) && empty($building_name) && empty($building_code)){ //Mandotory

// Compile a JRXML to Jasper
    /*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/rent_receipt.jrxml'))->execute();
    print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
    $r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/rent_receipt.jrxml'),false,array('pdf'),array("username" => $username,"Date1" => $Date1,"Date2" => $Date2,"building_name" => $building_name,"building_code" => $building_code,"management_type" => $management_type,"logo" => $logo),$db)->execute();

    $file= getReportUrl()."vendor/cossou/jasperphp/examples/rent_receipt.pdf";
    return redirect()->away($file);
    print_r($r);
  } else{

// Compile a JRXML to Jasper
    /*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/rent_receipt_compo.jrxml'))->execute();
    print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
    $r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/rent_receipt_compo.jrxml'),false,array('pdf'),array("username" => $username,"Date1" => $Date1,"Date2" => $Date2,"building_name" => $building_name,"building_code" => $building_code,"management_type" => $management_type,"logo" => $logo),$db)->execute();

    $file= getReportUrl()."vendor/cossou/jasperphp/examples/rent_receipt_compo.pdf";
    return redirect()->away($file);
    print_r($r);
  }
}else{
     if(!empty($Date1) && !empty($Date2) && empty($building_name) && empty($building_code)){ //Mandotory
// Compile a JRXML to Jasper
   /* $a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/rent_receipt_excel.jrxml'))->execute();
   print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
   $r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/rent_receipt_excel.jrxml'),false,array('xlsx'),array("username" => $username,"Date1" => $Date1,"Date2" => $Date2,"building_name" => $building_name,"building_code" => $building_code,"management_type" => $management_type,"logo" => $logo),$db)->execute();

   $file1= getReportUrl()."vendor/cossou/jasperphp/examples/rent_receipt_excel.xlsx";


   return redirect()->away($file1);
 }
 else{
    // Compile a JRXML to Jasper
  /*  $a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/rent_receipt_excel_compo.jrxml'))->execute();
  print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
  $r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/rent_receipt_excel_compo.jrxml'),false,array('xlsx'),array("username" => $username,"Date1" => $Date1,"Date2" => $Date2,"building_name" => $building_name,"building_code" => $building_code,"management_type" => $management_type,"logo" => $logo),$db)->execute();

  $file1= getReportUrl()."vendor/cossou/jasperphp/examples/rent_receipt_excel_compo.xlsx";


  return redirect()->away($file1);
}
}
}
}
public function rentBuildingAutocompleteCode(Request $request){
  $key = $request->term;

  $building =  $building =   Building::active()
  ->whereHas('tenantContract', function ($query)use($request) {
    $query->where('tenant_contract_status',1)->whereHas('rentReceiptGenerationList');
  })->where('building_name', 'ILIKE', '%'.$key.'%')
  ->select('id AS ids',DB::raw("CONCAT(building_name) as value"))
  ->get();
  return $building ;
}
public function rentBuildingCodeAutocompleteCode(Request $request){
  $key = $request->term;

  $building =  $building =   Building::active()
  ->whereHas('tenantContract', function ($query)use($request) {
    $query->where('tenant_contract_status',1)->whereHas('rentReceiptGenerationList');
  })->where('building_code', 'ILIKE', '%'.$key.'%')
  ->select('id AS ids',DB::raw("CONCAT(building_code) as value"))
  ->get();
  return $building ;
}

/*
 *
 * Rent Receipt ends
 *
 */

/*
 * Cash Receipts: every cash receipt (Rent, Deposit, General) in a period, in the Rent Receipt
 * PDF / Excel layout with a Receipt Type column and totals per type
 * (templates cash_receipt.jrxml / cash_receipt_excel.jrxml).
 */
public function showCashReceiptReport(){
  $buildings = Building::active()->orderBy('building_name','asc')->get();
  $managementTypes = \Modules\Masters\Entities\ManagementType::active()->get();
  return view('backoffice::reports.cash_receipt_report',compact('buildings','managementTypes'));
}

public function cashReceiptReportPdf(Request $request){
  $request->validate([
    'start_date'    => 'required|date',
    'end_date'      => 'required|date|after_or_equal:start_date',
    'download_type' => 'required|in:pdf,excel',
  ]);
  $db = config('report.database');
  $building = $request->building_name ? Building::find($request->building_name) : null;
  $params = array(
    'username'        => Auth::user()->username,
    'Date1'           => $request->start_date,
    'Date2'           => $request->end_date,
    'building_name'   => $building ? $building->building_name : '',
    'building_code'   => $building ? $building->building_code : '',
    'management_type' => (string) $request->management_type,
    'receipt_type'    => in_array((string) $request->receipt_type, ['0', '1', '2'], true) ? (string) $request->receipt_type : '', // 0 rent, 1 general, 2 deposit, '' all
    'logo'            => getLogoPath(),
  );
  if($request->download_type == 'pdf'){
    JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/cash_receipt.jrxml'),false,array('pdf'),$params,$db)->execute();
    return redirect()->away(getReportUrl()."vendor/cossou/jasperphp/examples/cash_receipt.pdf");
  }
  JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/cash_receipt_excel.jrxml'),false,array('xlsx'),$params,$db)->execute();
  return redirect()->away(getReportUrl()."vendor/cossou/jasperphp/examples/cash_receipt_excel.xlsx");
}

/*
 *
 * General Receipt starts
 *
 */
public function showGeneralReceiptReport(){
  // $buildings = Building::active()
  // ->whereHas('tenantContract', function ($query) {
  //   $query->where('tenant_contract_status',1)->whereHas('generalReceiptGenerationList');
  // })->orderBy('building_name','asc')
  // ->get();

  $buildings =  $building =   Building::active()
  ->whereHas('tenantContract', function ($query){
    $query->where('tenant_contract_status',1);
  })->orderBy('building_name','asc')
  ->get();
 
  return view('backoffice::reports.general_receipt_report',compact('buildings'));
}
public function generalReceiptReportPdf(Request $request){


 $db = config('report.database');
 $username = Auth::user()->username;
 $Date1 =  $request['start_date'];
 $Date2 =  $request['end_date'];
 $building =  $request['building_name'];
// print_r(json_encode($building));exit();

 if(!empty($building)){
  $building_name = Building::where('id',$building)->first()->building_name;
}
else{
  $building_name = '';
}
 $building_code =  $request['building_code'];
 $acc_code_val =  $request['acc_code_val'];
 $logo = getLogoPath();
 $jasper = new JasperPHP;
     //dd($tenant_code);
 if(isset($request->download_type)){

    if($request->download_type == 'pdf'){

      if(!empty($Date1) && !empty($Date2) && empty($building_name) && empty($building_code) && empty($acc_code_val)){ //Mandotory

          $r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/general_receipt_date.jrxml'),false,array('pdf'),array("username" => $username,"Date1" => $Date1,"Date2" => $Date2,"building_name" => $building_name,"building_code" => $building_code,"acc_code_val" => (int)$acc_code_val,"logo" => $logo),$db)->execute();
          $file= getReportUrl()."vendor/cossou/jasperphp/examples/general_receipt_date.pdf";
          return redirect()->away($file);
          print_r($r);
        }
        else{

          // $a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/tenant_contract_renewal_status.jrxml'))->execute();
          // var_dump($a);


            $r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/general_receipt_compo.jrxml'),false,array('pdf'),array("username" => $username,"Date1" => $Date1,"Date2" => $Date2,"building_name" => $building_name,"building_code" => $building_code,"acc_code_val" => (int)$acc_code_val,"logo" => $logo),$db)->execute();
            $file= getReportUrl()."vendor/cossou/jasperphp/examples/general_receipt_compo.pdf";
            return redirect()->away($file);
            print_r($r);
      }
    }
    else{

       if(!empty($Date1) && !empty($Date2) && empty($building_name) && empty($building_code) && empty($acc_code_val)){ //Mandotory

            $r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/general_receipt_excel_date.jrxml'),false,array('xlsx'),array("username" => $username,"Date1" => $Date1,"Date2" => $Date2,"building_name" => $building_name,"building_code" => $building_code,"acc_code_val" => (int)$acc_code_val,"logo" => $logo),$db)->execute();

            $file1= getReportUrl()."vendor/cossou/jasperphp/examples/general_receipt_excel_date.xlsx";


            return redirect()->away($file1);
          }
          else{
             
            $r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/general_receipt_excel_compo.jrxml'),false,array('xlsx'),array("username" => $username,"Date1" => $Date1,"Date2" => $Date2,"building_name" => $building_name,"building_code" => $building_code,"acc_code_val" => (int)$acc_code_val,"logo" => $logo),$db)->execute();

            $file1= getReportUrl()."vendor/cossou/jasperphp/examples/general_receipt_excel_compo.xlsx";


            return redirect()->away($file1);
          }
    }
  }  
}

public function generalBuildingAutocompleteCode(Request $request){
  $key = $request->term;

  $building = Building::active()
  ->whereHas('tenantContract', function ($query)use($request) {
    $query->where('tenant_contract_status',1)->whereHas('generalReceiptGenerationList');
  })->where('building_name', 'ILIKE', '%'.$key.'%')
  ->select('id AS ids',DB::raw("CONCAT(building_name) as value"))
  ->get();
  return $building ;
}
public function generalBuildingCodeAutocompleteCode(Request $request){
  $key = $request->term;

  $building = Building::active()
  ->whereHas('tenantContract', function ($query)use($request) {
    $query->where('tenant_contract_status',1)->whereHas('generalReceiptGenerationList');
  })->where('building_code', 'ILIKE', '%'.$key.'%')
  ->select('id AS ids',DB::raw("CONCAT(building_code) as value"))
  ->get();
  return $building ;
}
public function accountCodeReceiptAutocompleteCode(Request $request){
  $key = $request->term;

  $accountCodes = AccountCodes::where('acc_code_val', 'ILIKE', '%'.$key.'%')
  ->select('id AS ids',DB::raw("CONCAT(acc_code_val) as value"))
  ->get();
  return $accountCodes ;
}

/*
 *
 * General Receipt ends
 *
 */

/*
 *
 *Payment History starts
 *
 */
public function showPaymentHistoryReport(){
  $buildings =  $building =   Building::active()
  ->whereHas('tenantContract', function ($query){
    $query->where('tenant_contract_status',1)->whereHas('rentReceiptGenerationList');
  })->orderBy('building_name','asc')
  ->get();
  return view('backoffice::reports.payment_history_report',compact('buildings'));
}
public function paymentHistoryReportPdf(Request $request){
 $db = config('report.database');
 $user = Auth::user()->username;

 $building =  $request['building_id'];
 $unit = $request['u_id'];
 $tenant = $request['t_id'];

 // print($unit);exit();


 if(!empty($building)){
  $building_name = Building::where('id',$building)->first()->building_name;
}
else{
  $building_name = '';
}


if(!empty($unit)){
  $unit_name = Unit::where('id',$unit)->first()->unit_no;
}
else{
  $unit_name = '';
}

if(!empty($tenant)){
  $tenant_name = Tenant::where('id',$tenant)->first()->tenant_name;
}
else{
  $tenant_name = '';
}




 $logo = getLogoPath();
 $jasper = new JasperPHP;
     //dd($tenant_code);
 if(isset($request->download_type)){

  if($request->download_type == 'pdf'){
    if(!empty($building_name)){
      // Compile a JRXML to Jasper
/*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/tenant_payment_history.jrxml'))->execute();
print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
$r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/tenant_payment_history.jrxml'),false,array('pdf'),array("user" => $user,"building_name" => $building_name,"logo" => $logo,"unit_id"=>$unit_name,"tenant_id"=> $tenant_name),$db)->execute();

$file= getReportUrl()."vendor/cossou/jasperphp/examples/tenant_payment_history.pdf";
return redirect()->away($file);
print_r($r);

}else{
// Compile a JRXML to Jasper
/*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/tenant_payment_history_all.jrxml'))->execute();
print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
$r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/tenant_payment_history_all.jrxml'),false,array('pdf'),array("user" => $user,"building_name" => $building_name,"logo" => $logo,"unit_id"=>$unit_name,"tenant_id"=> $tenant_name),$db)->execute();

$file= getReportUrl()."vendor/cossou/jasperphp/examples/tenant_payment_history_all.pdf";
return redirect()->away($file);
print_r($r);
}  
}else{
    if(!empty($building_name)){
// Compile a JRXML to Jasper
/*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/tenant_payment_history_excel.jrxml'))->execute();
print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
$r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/tenant_payment_history_excel.jrxml'),false,array('xlsx'),array("user" => $user,"building_name" => $building_name,"logo" => $logo,"unit_id"=>$unit_name,"tenant_id"=> $tenant_name),$db)->execute();

$file1= getReportUrl()."vendor/cossou/jasperphp/examples/tenant_payment_history_excel.xlsx";


return redirect()->away($file1);
}else{
  // Compile a JRXML to Jasper
/*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/tenant_payment_history_all_excel.jrxml'))->execute();
print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
$r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/tenant_payment_history_all_excel.jrxml'),false,array('xlsx'),array("user" => $user,"building_name" => $building_name,"logo" => $logo,"unit_id"=>$unit_name,"tenant_id"=> $tenant_name),$db)->execute();

$file1= getReportUrl()."vendor/cossou/jasperphp/examples/tenant_payment_history_all_excel.xlsx";


return redirect()->away($file1);
}
}
}  
}

/*
 *
 *Payment History ends
 *
 */

/*
 *
 *Rent Amount collected through Legal Case starts
 *
 */
public function showLegalRentAmountReport(){
  return view('backoffice::reports.legal_rent_amount_report');
}
public function legalRentAmountReportPdf(Request $request){
 $db = config('report.database');
 $username = Auth::user()->username;
 $Date1 =  $request['start_date'];
 $Date2 =  $request['end_date'];
 $logo = getLogoPath();
 $jasper = new JasperPHP;
     //dd($tenant_code);
 if(isset($request->download_type)){

  if($request->download_type == 'pdf'){

// Compile a JRXML to Jasper
/*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/rent_amount_collected_through_legalcase.jrxml'))->execute();
print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
$r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/rent_amount_collected_through_legalcase.jrxml'),false,array('pdf'),array("username" => $username,"Date1" => $Date1,"Date2" => $Date2,"logo" => $logo),$db)->execute();

//$file= base_path(). "/vendor/cossou/jasperphp/examples/rent_amount_collected_through_legalcase.pdf";
//return response()->file($file); 

$file= getReportUrl()."vendor/cossou/jasperphp/examples/rent_amount_collected_through_legalcase.pdf";
       // dd($file);
return redirect()->away($file);
print_r($r);
}else{
/*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/rent_amount_collected_through_legalcase_excel.jrxml'))->execute();
print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
$r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/rent_amount_collected_through_legalcase_excel.jrxml'),false,array('xlsx'),array("username" => $username,"Date1" => $Date1,"Date2" => $Date2,"logo" => $logo),$db)->execute();

$file1= getReportUrl()."vendor/cossou/jasperphp/examples/rent_amount_collected_through_legalcase_excel.xlsx";


return redirect()->away($file1);
}
}    
}

/*
 *
 *Rent Amount collected through Legal Case ends
 *
 */

/*
 *
 *Tenancy Details by Building Wise starts
 *
 */
public function showtenancyDetailsReport(){
  $buildingTypes =  BuildingType::active()->get();
  return view('backoffice::reports.tenancy_details_report',compact('buildingTypes'));
}

public function tenancyDetailsReportPdf(Request $request){
  $user = Auth::user()->username;

  $building_name = $request['building_name'];
  $building_code = $request['building_code'];
  $building_type = $request['building_type'];
  $employee_name = $request['are'];
  $tenant_name   = $request['tenant_name'];

  if(!isset($request->download_type)){
    return;
  }

  // Filter type 5 = Tenant Name (detailed tenant report, PDF only)
  if($request->filter_type == 5){
    $tenant = DB::selectOne("
      SELECT tt.tenant_types_name, t.tenant_name, t.resident_id, t.passport_no,
             n.nationality, t.tenant_employer_name,
             CASE t.tenant_gender WHEN 0 THEN 'Male' ELSE 'Female' END as tenant_gender,
             t.designation, l.locations_name, t.tenant_contact_address,
             t.tenant_secondary_address, t.tenant_post_box, t.tenant_pc,
             t.tenant_contact_no, t.tenant_residence_tel, t.tenant_personal_email,
             t.tenant_ice_contact_no, bk.bank_name, t.tenant_acc_no, t.gsm_no
      FROM tenant t
      LEFT JOIN tenant_types tt ON t.tenant_type_id = tt.id
      LEFT JOIN nationalities n ON n.nationalityid = t.nationalities_id
      LEFT JOIN locations l ON l.id = t.location_id
      LEFT JOIN bank bk ON bk.id = t.bank_id
      WHERE t.tenant_name = ?
    ", [$tenant_name]);

    $contracts = DB::select("
      SELECT tc.tenant_contract_no, tc.tenant_contract_muncipality_agr_no,
             tc.tenant_contract_value, b.building_name, u.unit_no,
             tc.tenant_contract_rent, tc.tenant_contract_status,
             CASE WHEN tc.tenant_contract_status = 1 THEN 'Active' ELSE 'Inactive' END as contract_status
      FROM tenant t
      LEFT JOIN tenant_contracts tc ON t.id = tc.tenant_id
      LEFT JOIN buildings b ON b.id = tc.building_id
      LEFT JOIN units u ON u.id = tc.unit_id
      WHERE t.tenant_name = ?
    ", [$tenant_name]);

    $logoPath = public_path('img/logo_pdf.jpg');
    $logo = 'data:image/jpeg;base64,' . base64_encode(file_get_contents($logoPath));

    $data = compact('tenant', 'contracts', 'user', 'logo');
    $pdf = \PDF::loadView('backoffice::Reports.tenancy_detailed_report_pdf', $data)
              ->setPaper('a4', 'portrait');
    return $pdf->download('tenancy_detailed_report.pdf');
  }

  // Filter types 1-4: Building-wise tenancy details
  $filterType = $request->filter_type;

  // Determine WHERE clause based on filter type
  switch($filterType){
    case 1: $whereClause = 'building_name = ?';     $filterParam = $building_name; $filterLabel = 'Building Name'; break;
    case 2: $whereClause = 'building_code = ?';      $filterParam = $building_code; $filterLabel = 'Building Code'; break;
    case 3: $whereClause = 'building_types_name = ?'; $filterParam = $building_type; $filterLabel = 'Building Type'; break;
    case 4: $whereClause = 'employee_name = ?';      $filterParam = $employee_name; $filterLabel = 'ARE'; break;
    default: return;
  }

  $rows = DB::select("
    SELECT * FROM (
      SELECT DISTINCT tc.unit_usage, u.unit_vaccant_status, b.building_name, b.building_code,
             u.unit_no, ut.unit_types_name, tc.tenant_contract_no, tc.tenant_contract_rent,
             tc.tenant_contract_start_date, tc.tenant_contract_valid_to_date,
             null::date AS termination_date, t.tenant_name,
             CASE WHEN u.unit_vaccant_status = 0 THEN 'Yes' ELSE 'No' END AS vaccant_status,
             pm.payment_method_code, tc.tenant_contract_last_paid_date,
             t.tenant_contact_no, bt.building_types_name, e.employee_name,
             'active' AS row_flag
      FROM units u
      LEFT JOIN buildings b ON b.id = u.building_id
      LEFT JOIN building_types bt ON bt.id = b.building_type_id
      LEFT JOIN unit_types ut ON ut.id = u.unit_type_id
      LEFT JOIN tenant_contracts tc ON tc.unit_id = u.id
      LEFT JOIN tenant t ON t.id = tc.tenant_id
      LEFT JOIN (
        SELECT pb.building_id, employee_name FROM employees emp
        LEFT JOIN users us ON emp.id = us.user_type_id
        LEFT JOIN are_buildings are ON us.id = are.user_id
        LEFT JOIN preferred_buildings pb ON are.id = pb.are_building_id
        WHERE pb.assign_to IS NULL
      ) e ON e.building_id = b.id
      LEFT JOIN payment_method pm ON tc.tenant_contract_payment_type = pm.payment_method_index
      WHERE (tc.work_flow_processes_code = '104' OR u.unit_vaccant_status IN (1,2))
        AND tc.tenant_contract_status = '1' AND u.unit_status = '1' AND now() >= u.created_at

      UNION

      -- Occupied units with no currently-active contract (e.g. mid-renewal: previous
      -- contract expired, replacement contract not yet approved/started). Without this
      -- branch such units are silently dropped from the report entirely.
      SELECT * FROM (
        SELECT DISTINCT ON (u.id) tc.unit_usage, u.unit_vaccant_status, b.building_name, b.building_code,
               u.unit_no, ut.unit_types_name, tc.tenant_contract_no, tc.tenant_contract_rent,
               tc.tenant_contract_start_date, tc.tenant_contract_valid_to_date,
               null::date AS termination_date, t.tenant_name,
               CASE WHEN u.unit_vaccant_status = 0 THEN 'Yes' ELSE 'No' END AS vaccant_status,
               pm.payment_method_code, tc.tenant_contract_last_paid_date,
               t.tenant_contact_no, bt.building_types_name, e.employee_name,
               'pending' AS row_flag
        FROM units u
        LEFT JOIN buildings b ON b.id = u.building_id
        LEFT JOIN building_types bt ON bt.id = b.building_type_id
        LEFT JOIN unit_types ut ON ut.id = u.unit_type_id
        LEFT JOIN tenant_contracts tc ON tc.unit_id = u.id
        LEFT JOIN tenant t ON t.id = tc.tenant_id
        LEFT JOIN (
          SELECT pb.building_id, employee_name FROM employees emp
          LEFT JOIN users us ON emp.id = us.user_type_id
          LEFT JOIN are_buildings are ON us.id = are.user_id
          LEFT JOIN preferred_buildings pb ON are.id = pb.are_building_id
          WHERE pb.assign_to IS NULL
        ) e ON e.building_id = b.id
        LEFT JOIN payment_method pm ON tc.tenant_contract_payment_type = pm.payment_method_index
        WHERE u.unit_vaccant_status IN (1,2) AND u.unit_status = '1' AND now() >= u.created_at
          AND NOT EXISTS (
            SELECT 1 FROM tenant_contracts tcx
            WHERE tcx.unit_id = u.id AND tcx.tenant_contract_status = '1'
          )
        ORDER BY u.id, tc.tenant_contract_effective_date DESC NULLS LAST, tc.id DESC
      ) occ_no_active

      UNION

      SELECT DISTINCT tc.unit_usage, u.unit_vaccant_status, b.building_name, b.building_code,
             u.unit_no, ut.unit_types_name, tc.tenant_contract_no, u.unit_base_rent::float,
             tc.tenant_contract_start_date, tc.tenant_contract_valid_to_date,
             null::date AS termination_date, t.tenant_name,
             CASE WHEN u.unit_vaccant_status = 0 THEN 'Yes' ELSE 'No' END AS vaccant_status,
             pm.payment_method_code, tc.tenant_contract_last_paid_date,
             t.tenant_contact_no, bt.building_types_name, e.employee_name,
             'vacant' AS row_flag
      FROM units u
      LEFT JOIN buildings b ON b.id = u.building_id
      LEFT JOIN building_types bt ON bt.id = b.building_type_id
      LEFT JOIN unit_types ut ON ut.id = u.unit_type_id
      LEFT JOIN tenant_contracts tc ON tc.unit_id = u.id
      LEFT JOIN tenant t ON t.id = tc.tenant_id
      LEFT JOIN (
        SELECT pb.building_id, employee_name FROM employees emp
        LEFT JOIN users us ON emp.id = us.user_type_id
        LEFT JOIN are_buildings are ON us.id = are.user_id
        LEFT JOIN preferred_buildings pb ON are.id = pb.are_building_id
        WHERE pb.assign_to IS NULL
      ) e ON e.building_id = b.id
      LEFT JOIN payment_method pm ON tc.tenant_contract_payment_type = pm.payment_method_index
      WHERE u.unit_vaccant_status = '0' AND tc.tenant_contract_no IS NULL
        AND u.unit_status = '1' AND now() >= u.created_at

      UNION

      SELECT DISTINCT tc.unit_usage, u.unit_vaccant_status, b.building_name, b.building_code,
             u.unit_no, ut.unit_types_name, a.tenant_contract_no, tc.tenant_contract_rent,
             tc.tenant_contract_start_date, tc.tenant_contract_valid_to_date,
             a.terminationdate AS termination_date, t.tenant_name,
             CASE WHEN u.unit_vaccant_status = 0 THEN 'Yes' ELSE 'No' END AS vaccant_status,
             pm.payment_method_code, tc.tenant_contract_last_paid_date,
             t.tenant_contact_no, bt.building_types_name, e.employee_name,
             'vacant' AS row_flag
      FROM units u
      LEFT JOIN buildings b ON b.id = u.building_id
      LEFT JOIN unit_types ut ON ut.id = u.unit_type_id
      LEFT JOIN building_types bt ON bt.id = b.building_type_id
      LEFT JOIN (
        SELECT pb.building_id, employee_name FROM employees emp
        LEFT JOIN users us ON emp.id = us.user_type_id
        LEFT JOIN are_buildings are ON us.id = are.user_id
        LEFT JOIN preferred_buildings pb ON are.id = pb.are_building_id
        WHERE pb.assign_to IS NULL
      ) e ON e.building_id = b.id
      LEFT JOIN (
        SELECT DISTINCT u.unit_code, MAX(tenant_contract_no) AS tenant_contract_no,
               MAX(tr.termination_date) AS terminationdate,
               MAX(tc.tenant_contract_valid_from_date) AS contract_start_date
        FROM units u
        LEFT JOIN tenant_contracts tc ON tc.unit_id = u.id
        LEFT JOIN termination tr ON tr.contract_id = tc.id
        WHERE tenant_contract_status = '0' AND u.unit_vaccant_status = '0' AND u.unit_status = '1'
        GROUP BY unit_code
      ) a ON a.unit_code = u.unit_code
      LEFT JOIN tenant_contracts tc ON tc.tenant_contract_no = a.tenant_contract_no
      LEFT JOIN payment_method pm ON tc.tenant_contract_payment_type = pm.payment_method_index
      LEFT JOIN tenant t ON t.id = tc.tenant_id
      WHERE (tc.work_flow_processes_code = '104' OR u.unit_vaccant_status = '0')
        AND tc.tenant_contract_status = '0' AND u.unit_status = '1' AND now() >= u.created_at
      ORDER BY unit_no
    ) x
    WHERE {$whereClause}
    ORDER BY building_name, unit_no
  ", [$filterParam]);

  $collection   = collect($rows);
  $totalUnits   = $collection->count();
  $occupiedCount = $collection->where('unit_vaccant_status', '!=', 0)->count();
  $vacantCount  = $collection->where('unit_vaccant_status', 0)->count();
  $totalRent    = $collection->where('unit_vaccant_status', '!=', 0)->sum(function($row){
    return (float)$row->tenant_contract_rent;
  });

  $data = compact('rows', 'user', 'totalUnits', 'occupiedCount', 'vacantCount', 'totalRent', 'filterLabel');
  $data['filterValue'] = $filterParam;

  if($request->download_type == 'pdf'){
    $logoPath = public_path('img/logo_pdf.jpg');
    $data['logo'] = 'data:image/jpeg;base64,' . base64_encode(file_get_contents($logoPath));
    $pdf = \PDF::loadView('backoffice::Reports.tenancy_details_report_pdf', $data)
              ->setPaper('a4', 'landscape');
    return $pdf->download('tenancy_details_report.pdf');
  } else {
    return \Excel::download(new TenancyDetailsReportExport($data), 'tenancy_details_report.xlsx');
  }
}

/*
 *
 *Tenancy Details by Building Wise ends
 *
 */

/*
 *
 *Tenancy Details MERA starts
 *
 */

public function showtenancyDetailsMeraReport(){
  $buildings = Building::active()->where('building_name', 'ILIKE', '%-MERA')->orderBy('building_name','asc')->get();
  return view('backoffice::Reports.tenancy_details_mera_report', compact('buildings'));
}

public function tenancyDetailsMeraReportDownload(Request $request){
  $user = Auth::user()->username;
  $buildingIds = $request->building_ids;
  $downloadType = $request->download_type;

  if(!$buildingIds || !$downloadType){
    return;
  }

  $logoPath = public_path('img/logo_pdf.jpg');
  $logo = 'data:image/jpeg;base64,' . base64_encode(file_get_contents($logoPath));

  $files = [];
  $tempDir = storage_path('app/temp/tenancy_details_mera_' . time());
  if (!file_exists($tempDir)) {
    mkdir($tempDir, 0755, true);
  }

  foreach ($buildingIds as $buildingId) {
    $building = Building::find($buildingId);
    if(!$building){
      continue;
    }
    $buildingName = $building->building_name;

    $rows = DB::select("
      SELECT * FROM (
        SELECT DISTINCT tc.unit_usage, u.unit_vaccant_status, b.building_name, b.building_code,
               u.unit_no, ut.unit_types_name, tc.tenant_contract_no, tc.tenant_contract_rent,
               tc.tenant_contract_start_date, tc.tenant_contract_valid_to_date,
               null::date AS termination_date, t.tenant_name,
               CASE WHEN u.unit_vaccant_status = 0 THEN 'Yes' ELSE 'No' END AS vaccant_status,
               pm.payment_method_code, tc.tenant_contract_last_paid_date,
               t.tenant_contact_no, bt.building_types_name, e.employee_name,
               'active' AS row_flag
        FROM units u
        LEFT JOIN buildings b ON b.id = u.building_id
        LEFT JOIN building_types bt ON bt.id = b.building_type_id
        LEFT JOIN unit_types ut ON ut.id = u.unit_type_id
        LEFT JOIN tenant_contracts tc ON tc.unit_id = u.id
        LEFT JOIN tenant t ON t.id = tc.tenant_id
        LEFT JOIN (
          SELECT pb.building_id, employee_name FROM employees emp
          LEFT JOIN users us ON emp.id = us.user_type_id
          LEFT JOIN are_buildings are ON us.id = are.user_id
          LEFT JOIN preferred_buildings pb ON are.id = pb.are_building_id
          WHERE pb.assign_to IS NULL
        ) e ON e.building_id = b.id
        LEFT JOIN payment_method pm ON tc.tenant_contract_payment_type = pm.payment_method_index
        WHERE (tc.work_flow_processes_code = '104' OR u.unit_vaccant_status IN (1,2))
          AND tc.tenant_contract_status = '1' AND u.unit_status = '1' AND now() >= u.created_at

        UNION

        -- Occupied units with no currently-active contract (e.g. mid-renewal: previous
        -- contract expired, replacement contract not yet approved/started). Without this
        -- branch such units are silently dropped from the report entirely.
        SELECT * FROM (
          SELECT DISTINCT ON (u.id) tc.unit_usage, u.unit_vaccant_status, b.building_name, b.building_code,
                 u.unit_no, ut.unit_types_name, tc.tenant_contract_no, tc.tenant_contract_rent,
                 tc.tenant_contract_start_date, tc.tenant_contract_valid_to_date,
                 null::date AS termination_date, t.tenant_name,
                 CASE WHEN u.unit_vaccant_status = 0 THEN 'Yes' ELSE 'No' END AS vaccant_status,
                 pm.payment_method_code, tc.tenant_contract_last_paid_date,
                 t.tenant_contact_no, bt.building_types_name, e.employee_name,
                 'pending' AS row_flag
          FROM units u
          LEFT JOIN buildings b ON b.id = u.building_id
          LEFT JOIN building_types bt ON bt.id = b.building_type_id
          LEFT JOIN unit_types ut ON ut.id = u.unit_type_id
          LEFT JOIN tenant_contracts tc ON tc.unit_id = u.id
          LEFT JOIN tenant t ON t.id = tc.tenant_id
          LEFT JOIN (
            SELECT pb.building_id, employee_name FROM employees emp
            LEFT JOIN users us ON emp.id = us.user_type_id
            LEFT JOIN are_buildings are ON us.id = are.user_id
            LEFT JOIN preferred_buildings pb ON are.id = pb.are_building_id
            WHERE pb.assign_to IS NULL
          ) e ON e.building_id = b.id
          LEFT JOIN payment_method pm ON tc.tenant_contract_payment_type = pm.payment_method_index
          WHERE u.unit_vaccant_status IN (1,2) AND u.unit_status = '1' AND now() >= u.created_at
            AND NOT EXISTS (
              SELECT 1 FROM tenant_contracts tcx
              WHERE tcx.unit_id = u.id AND tcx.tenant_contract_status = '1'
            )
          ORDER BY u.id, tc.tenant_contract_effective_date DESC NULLS LAST, tc.id DESC
        ) occ_no_active

        UNION

        SELECT DISTINCT tc.unit_usage, u.unit_vaccant_status, b.building_name, b.building_code,
               u.unit_no, ut.unit_types_name, tc.tenant_contract_no, u.unit_base_rent::float,
               tc.tenant_contract_start_date, tc.tenant_contract_valid_to_date,
               null::date AS termination_date, t.tenant_name,
               CASE WHEN u.unit_vaccant_status = 0 THEN 'Yes' ELSE 'No' END AS vaccant_status,
               pm.payment_method_code, tc.tenant_contract_last_paid_date,
               t.tenant_contact_no, bt.building_types_name, e.employee_name,
               'vacant' AS row_flag
        FROM units u
        LEFT JOIN buildings b ON b.id = u.building_id
        LEFT JOIN building_types bt ON bt.id = b.building_type_id
        LEFT JOIN unit_types ut ON ut.id = u.unit_type_id
        LEFT JOIN tenant_contracts tc ON tc.unit_id = u.id
        LEFT JOIN tenant t ON t.id = tc.tenant_id
        LEFT JOIN (
          SELECT pb.building_id, employee_name FROM employees emp
          LEFT JOIN users us ON emp.id = us.user_type_id
          LEFT JOIN are_buildings are ON us.id = are.user_id
          LEFT JOIN preferred_buildings pb ON are.id = pb.are_building_id
          WHERE pb.assign_to IS NULL
        ) e ON e.building_id = b.id
        LEFT JOIN payment_method pm ON tc.tenant_contract_payment_type = pm.payment_method_index
        WHERE u.unit_vaccant_status = '0' AND tc.tenant_contract_no IS NULL
          AND u.unit_status = '1' AND now() >= u.created_at

        UNION

        SELECT DISTINCT tc.unit_usage, u.unit_vaccant_status, b.building_name, b.building_code,
               u.unit_no, ut.unit_types_name, a.tenant_contract_no, tc.tenant_contract_rent,
               tc.tenant_contract_start_date, tc.tenant_contract_valid_to_date,
               a.terminationdate AS termination_date, t.tenant_name,
               CASE WHEN u.unit_vaccant_status = 0 THEN 'Yes' ELSE 'No' END AS vaccant_status,
               pm.payment_method_code, tc.tenant_contract_last_paid_date,
               t.tenant_contact_no, bt.building_types_name, e.employee_name,
               'vacant' AS row_flag
        FROM units u
        LEFT JOIN buildings b ON b.id = u.building_id
        LEFT JOIN unit_types ut ON ut.id = u.unit_type_id
        LEFT JOIN building_types bt ON bt.id = b.building_type_id
        LEFT JOIN (
          SELECT pb.building_id, employee_name FROM employees emp
          LEFT JOIN users us ON emp.id = us.user_type_id
          LEFT JOIN are_buildings are ON us.id = are.user_id
          LEFT JOIN preferred_buildings pb ON are.id = pb.are_building_id
          WHERE pb.assign_to IS NULL
        ) e ON e.building_id = b.id
        LEFT JOIN (
          SELECT DISTINCT u.unit_code, MAX(tenant_contract_no) AS tenant_contract_no,
                 MAX(tr.termination_date) AS terminationdate,
                 MAX(tc.tenant_contract_valid_from_date) AS contract_start_date
          FROM units u
          LEFT JOIN tenant_contracts tc ON tc.unit_id = u.id
          LEFT JOIN termination tr ON tr.contract_id = tc.id
          WHERE tenant_contract_status = '0' AND u.unit_vaccant_status = '0' AND u.unit_status = '1'
          GROUP BY unit_code
        ) a ON a.unit_code = u.unit_code
        LEFT JOIN tenant_contracts tc ON tc.tenant_contract_no = a.tenant_contract_no
        LEFT JOIN payment_method pm ON tc.tenant_contract_payment_type = pm.payment_method_index
        LEFT JOIN tenant t ON t.id = tc.tenant_id
        WHERE (tc.work_flow_processes_code = '104' OR u.unit_vaccant_status = '0')
          AND tc.tenant_contract_status = '0' AND u.unit_status = '1' AND now() >= u.created_at
        ORDER BY unit_no
      ) x
      WHERE building_name = ?
      ORDER BY building_name, unit_no
    ", [$buildingName]);

    $collection    = collect($rows);
    $totalUnits    = $collection->count();
    $occupiedCount = $collection->where('unit_vaccant_status', '!=', 0)->count();
    $vacantCount   = $collection->where('unit_vaccant_status', 0)->count();
    $totalRent     = $collection->where('unit_vaccant_status', '!=', 0)->sum(function($row){
      return (float)$row->tenant_contract_rent;
    });

    $data = [
      'rows'          => $rows,
      'user'          => $user,
      'totalUnits'    => $totalUnits,
      'occupiedCount' => $occupiedCount,
      'vacantCount'   => $vacantCount,
      'totalRent'     => $totalRent,
      'filterLabel'   => 'Building Name',
      'filterValue'   => $buildingName,
    ];

    $safeName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $buildingName);

    if($downloadType == 'pdf'){
      $data['logo'] = $logo;
      $fileName = 'tenancy_details_' . $safeName . '.pdf';
      $pdf = \PDF::loadView('backoffice::Reports.tenancy_details_report_pdf', $data)
                ->setPaper('a4', 'landscape');
      $filePath = $tempDir . '/' . $fileName;
      $pdf->save($filePath);
    } else {
      $fileName = 'tenancy_details_' . $safeName . '.xlsx';
      $filePath = $tempDir . '/' . $fileName;
      $content = \Excel::raw(new TenancyDetailsReportExport($data), \Maatwebsite\Excel\Excel::XLSX);
      file_put_contents($filePath, $content);
    }

    $files[] = ['path' => $filePath, 'name' => $fileName];
  }

  if(empty($files)){
    return;
  }

  // If only 1 building, return file directly
  if (count($files) === 1) {
    $file = $files[0];
    return response()->download($file['path'], $file['name'])->deleteFileAfterSend(true);
  }

  // Multiple buildings: create ZIP
  $zipFileName = 'Tenancy_Details_MERA_' . time() . '.zip';
  $zipPath = $tempDir . '/' . $zipFileName;
  $zip = new ZipArchive();
  if ($zip->open($zipPath, ZipArchive::CREATE) === true) {
    foreach ($files as $file) {
      $zip->addFile($file['path'], $file['name']);
    }
    $zip->close();
  }

  // Cleanup individual files after zipping
  foreach ($files as $file) {
    if (file_exists($file['path'])) {
      unlink($file['path']);
    }
  }

  return response()->download($zipPath, $zipFileName)->deleteFileAfterSend(true);
}

/*
 *
 *Tenancy Details MERA ends
 *
 */

public function tenancyBuildingReportAutocompleteCode(Request $request){
  $key = $request->term;

  $building =   Building::active()->where('building_name', 'ILIKE', '%'.$key.'%')
  ->select('id AS ids',DB::raw("CONCAT(building_name) as value"))
  ->get();
  return $building ;
}
public function tenancyBuildingCodeAutocompleteCode(Request $request){
  $key = $request->term;

  $building =   Building::active()->where('building_code', 'ILIKE', '%'.$key.'%')
  ->select('id AS ids',DB::raw("CONCAT(building_code) as value"))
  ->get();
  return $building ;
}
public function buildingTypeAutocompleteCode(Request $request){
  $key = $request->term;

  $building =   BuildingType::active()
  ->whereHas('buildingInfo', function ($query)use($request) {
    $query->active();
  })->where('building_types_name', 'ILIKE', '%'.$key.'%')
  ->select('id AS ids',DB::raw("CONCAT(building_types_name) as value"))
  ->get();
  return $building ;
}
public function tenantNameReportAutocompleteCode(Request $request){
  $key = $request->term;

  $tenant =   Tenant::active()->whereHas('tenantContracts')->where('tenant_name', 'ILIKE', '%'.$key.'%')
  ->select('id AS ids',DB::raw("CONCAT(tenant_name) as value"))
  ->get();
  return $tenant ;
}

/*
 *
 *Tenancy Details by Building Wise ends
 *
 */

/*
 *
 *Tenant receivable as on (Date Range) starts
 *
 */
public function showtenantReceivablesReport(){
  $managementTypes = ManagementType::active()->get();
  return view('backoffice::reports.tenant_receivables_report',compact('managementTypes'));
}
public function tenantReceivablesReportPdf(Request $request){
 // dd($request->all());
  $db = config('report.database');
  $user = Auth::user()->username;
  $buildingname =  $request['building_name'];
  $buildingno =  $request['building_no'];
  $tenantname =  $request['tenant_name'];
  $managementtypesname =  $request['management_type'];
  $employee_name =  $request['are'];
  //$Date1 =  $request['start_date'];
  $Date2 =  $request['end_date'];
  $logo = getLogoPath();
  $jasper = new JasperPHP;
    // dd($date1);
  if(isset($request->download_type)){

    if($request->download_type == 'pdf'){

    if( !empty($Date2) && empty($buildingname) && empty($buildingno) && empty($tenantname) && empty($managementtypesname) && empty($employee_name)){ //Mandotory
     // Compile a JRXML to Jasper
/*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/R19RentReceivableasonDate_date.jrxml'))->execute();
print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
$r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/R19RentReceivableasonDate_date.jrxml'),false,array('pdf'),array("user" => $user,"Date2" => $Date2,"logo" => $logo),$db)->execute();

$file= getReportUrl()."vendor/cossou/jasperphp/examples/R19RentReceivableasonDate_date.pdf";
return redirect()->away($file);
print_r($r);
}
else{
/*      // Compile a JRXML to Jasper
$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/R19RentReceivableasonDate_Combo.jrxml'))->execute();
print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
$r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/R19RentReceivableasonDate_Combo.jrxml'),false,array('pdf'),array("user" => $user,"buildingname" => $buildingname,"buildingno" => $buildingno,"tenantname" => $tenantname,"managementtypesname" => $managementtypesname,"employeename" => $employee_name,"Date2" => $Date2,"logo" => $logo),$db)->execute();

$file= getReportUrl()."vendor/cossou/jasperphp/examples/R19RentReceivableasonDate_Combo.pdf";
return redirect()->away($file);
print_r($r);
}  

}else{

  if( !empty($Date2) && empty($buildingname) && empty($buildingno) && empty($tenantname) && empty($managementtypesname) && empty($employee_name)){
   //dd(4);
// Compile a JRXML to Jasper
    /*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/R19RentReceivableasonDate_excel_date.jrxml'))->execute();
    print_r($a);*/
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
$r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/R19RentReceivableasonDate_excel_date.jrxml'),false,array('xlsx'),array("user" => $user,"Date2" => $Date2,"logo" => $logo),$db)->execute();

$file1= getReportUrl()."vendor/cossou/jasperphp/examples/R19RentReceivableasonDate_excel_date.xlsx";
return redirect()->away($file1);
}else{
// Compile a JRXML to Jasper
 /* $a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/R19RentReceivableasonDate_excel_combo.jrxml'))->execute();
  print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
$r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/R19RentReceivableasonDate_excel_combo.jrxml'),false,array('xlsx'),array("user" => $user,"buildingname" => $buildingname,"buildingno" => $buildingno,"tenantname" => $tenantname,"managementtypesname" => $managementtypesname,"employeename" => $employee_name,"Date2" => $Date2,"logo" => $logo),$db)->execute();

$file1= getReportUrl()."vendor/cossou/jasperphp/examples/R19RentReceivableasonDate_excel_combo.xlsx";
return redirect()->away($file1);
}
}  
}  
}

/*
 *
 *Tenant receivable as on (Date Range) starts
 *
 */

/*
 *
 *Tenant receivable v2 starts
 *
 */
public function showtenantReceivablesReportV2(){
  $managementTypes = ManagementType::active()->get();
  return view('backoffice::reports.tenant_receivables_report_v2', compact('managementTypes'));
}

public function tenantReceivablesReportPdfV2(Request $request){
  \Validator::make($request->all(), ['end_date' => 'required|date', 'download_type' => 'required|in:pdf,excel'])->validate();
  $user         = Auth::user()->username;
  $buildingname = $request['building_name'] ?? '';
  $buildingno   = $request['building_no'] ?? '';
  $tenantname   = $request['tenant_name'] ?? '';
  $managetype   = $request['management_type'] ?? '';
  $are          = $request['are'] ?? '';
  $pdcFilter    = $request['pdc_filter'] ?? ''; // '', 'have' or 'no'
  $date2        = $request['end_date'];
  $downloadType = $request['download_type'];

  $logoPath   = public_path('img/logo_pdf.jpg');
  $logo       = 'data:image/jpeg;base64,' . base64_encode(file_get_contents($logoPath));

  $this->raiseMemoryLimit('256M');
  set_time_limit(300);
  // same calculation as the Tenant Aging Report (RentDues / RentLedger): dues and receipts up to the date
  $rentDues = app(RentDues::class);
  $dues = $rentDues->forDate($date2, $date2, [
    'building_name'   => $buildingname,
    'building_no'     => $buildingno,
    'tenant_name'     => $tenantname,
    'management_type' => $managetype,
    'are'             => $are,
  ]);
  $owing = array_keys(array_filter($dues, function ($d) { return $d->ledger['balance'] > 0; }));
  $rows = ReceivableReportRows::build($dues, $rentDues->details($owing));
  unset($dues);

  // pdc column is '' / 'Full' / 'Partial'; Full and Partial both count as having a PDC
  if ($pdcFilter === 'have') {
    $rows = array_values(array_filter($rows, function ($r) { return trim($r->pdc ?? '') !== ''; }));
  } elseif ($pdcFilter === 'no') {
    $rows = array_values(array_filter($rows, function ($r) { return trim($r->pdc ?? '') === ''; }));
  }
  $pdcLabel = ['have' => 'Have PDC', 'no' => 'No PDC'][$pdcFilter] ?? '';

  $data = [
    'rows'    => $rows,
    'date'    => $date2,
    'user'    => $user,
    'logo'    => $logo,
    'filters' => [
      'building_name'   => $buildingname,
      'building_no'     => $buildingno,
      'tenant_name'     => $tenantname,
      'management_type' => $managetype,
      'are'             => $are,
      'pdc'             => $pdcLabel,
    ],
  ];

  if ($downloadType == 'pdf') {
    try {
      $fmtDate = function($d) { return $d ? date('d/m/Y', strtotime($d)) : ''; };

      require_once base_path('vendor/setasign/fpdf/fpdf.php');

      // Column widths in mm (A3 landscape = 420mm, margins 10 each = 400mm usable)
      // Arial 6pt ≈ 1.3mm per char. ContName/AREName need extra space for long names.
      $cols = [
        'Sl'       => 7,
        'Tenant'   => 38,
        'AgrmtNo'  => 26,
        'Unit'     => 14,
        'RentPM'   => 18,
        'From'     => 18,
        'To'       => 18,
        'PayMode'  => 20,
        'LastRecv' => 18,
        'TotalDue' => 20,
        'PaidTill' => 18,
        'AmtRecvd' => 20,
        'NetAmt'   => 20,
        'Contact'  => 20,
        'PDC'      => 10,
        'ChqClose' => 13,
        'ContName' => 34,
        'MgmtType' => 20,
        'AREName'  => 28,
      ];
      $totalW = array_sum($cols); // 390

      // Truncate text to fit cell (Arial 6pt ≈ 1.35mm/char)
      $fit = function($text, $w) {
        $max = (int)($w / 1.35);
        return mb_strlen($text) > $max ? mb_substr($text, 0, $max - 1) . '~' : $text;
      };

      $pdf = new \FPDF('L', 'mm', 'A3');
      $pdf->SetAutoPageBreak(true, 10);
      $pdf->SetMargins(10, 10, 10);
      $pdf->AddPage();
      $pdf->SetFont('Arial', '', 8);

      // --- Header ---
      $pdf->SetFont('Arial', 'B', 14);
      $pdf->Cell($totalW, 7, 'Rent Receivable as on Date', 0, 1, 'C');
      $pdf->SetFont('Arial', 'B', 11);
      $pdf->Cell($totalW, 6, date('d/m/Y', strtotime($date2)), 0, 1, 'C');
      $pdf->SetFont('Arial', '', 7);
      $pdf->Cell($totalW, 5, 'Generated: ' . date('d/m/Y H:i') . '   User: ' . $user, 0, 1, 'R');

      $filters = [];
      if ($buildingname) $filters[] = 'Building: ' . $buildingname;
      if ($buildingno)   $filters[] = 'Bldg No: '  . $buildingno;
      if ($tenantname)   $filters[] = 'Tenant: '   . $tenantname;
      if ($managetype)   $filters[] = 'Mgmt: '     . $managetype;
      if ($are)          $filters[] = 'ARE: '      . $are;
      if ($pdcLabel)     $filters[] = 'PDC: '      . $pdcLabel;
      if ($filters) {
        $pdf->SetFont('Arial', 'B', 7);
        $pdf->Cell($totalW, 5, implode('   ', $filters), 0, 1, 'L');
      }
      $pdf->Ln(1);

      // --- Table header ---
      $pdf->SetFillColor(4, 93, 194);
      $pdf->SetTextColor(255, 255, 255);
      $pdf->SetFont('Arial', 'B', 6);
      $pdf->SetLineWidth(0.2);
      foreach ($cols as $label => $w) {
        $pdf->Cell($w, 6, $label, 1, 0, 'C', true);
      }
      $pdf->Ln();
      $pdf->SetTextColor(0, 0, 0);

      // --- Group rows by building ---
      $grouped = [];
      foreach ($rows as $row) {
        $grouped[$row->buildingname][] = $row;
      }
      unset($rows);

      $sl = 0;
      $grandTotal = $grandAmt = $grandNet = 0;
      $even = false;

      foreach ($grouped as $buildingName => $buildingRows) {
        // Building header row
        $pdf->SetFillColor(160, 201, 242);
        $pdf->SetFont('Arial', 'B', 7);
        $pdf->Cell($totalW, 5, $fit($buildingName, $totalW), 1, 1, 'L', true);

        $bTotal = $bAmt = $bNet = 0;
        $pdf->SetFont('Arial', '', 6);

        foreach ($buildingRows as $row) {
          $sl++;
          $bTotal += $row->totaldue        ?? 0;
          $bAmt   += $row->amount_received ?? 0;
          $bNet   += $row->netamtdue       ?? 0;

          $even = !$even;
          if ($even) {
            $pdf->SetFillColor(220, 235, 245);
          } else {
            $pdf->SetFillColor(255, 255, 255);
          }

          $cells = [
            'Sl'       => [$sl,                                                          'C'],
            'Tenant'   => [$fit($row->tenant_name    ?? '', $cols['Tenant']),             'L'],
            'AgrmtNo'  => [$row->contract_no    ?? '',                                   'C'],
            'Unit'     => [$row->unit_code       ?? '',                                   'C'],
            'RentPM'   => [number_format($row->rentper_month ?? 0, 3),                   'R'],
            'From'     => [$fmtDate($row->start_date),                                   'C'],
            'To'       => [$fmtDate($row->end_date),                                     'C'],
            'PayMode'  => [$fit($row->paymentmode ?? '', $cols['PayMode']),               'C'],
            'LastRecv' => [$fmtDate($row->receipt_date),                                 'C'],
            'TotalDue' => [number_format($row->totaldue        ?? 0, 3),                 'R'],
            'PaidTill' => [$fmtDate($row->lastpaid_till),                                    'C'],
            'AmtRecvd' => [number_format($row->amount_received ?? 0, 3),                   'R'],
            'NetAmt'   => [number_format($row->netamtdue       ?? 0, 3),                   'R'],
            'Contact'  => [$row->contact_no     ?? '',                                     'C'],
            'PDC'      => [$row->pdc             ?? '',                                     'C'],
            'ChqClose' => [$row->pdc_closed      ?? '',                                     'C'],
            'ContName' => [$fit($row->contact_person  ?? '', $cols['ContName']),            'L'],
            'MgmtType' => [$fit($row->management_type ?? '', $cols['MgmtType']),            'C'],
            'AREName'  => [$fit($row->employee_name   ?? '', $cols['AREName']),             'L'],
          ];
          foreach ($cells as $key => [$val, $align]) {
            $pdf->Cell($cols[$key], 5, $val, 1, 0, $align, true);
          }
          $pdf->Ln();
        }

        // Building subtotal
        $grandTotal += $bTotal;
        $grandAmt   += $bAmt;
        $grandNet   += $bNet;

        $subW = array_sum(array_slice(array_values($cols), 0, 9));
        $pdf->SetFillColor(232, 244, 252);
        $pdf->SetFont('Arial', 'B', 6);
        $pdf->Cell($subW, 5, 'Total :', 1, 0, 'R', true);
        $pdf->Cell($cols['TotalDue'], 5, number_format($bTotal, 3), 1, 0, 'R', true);
        $pdf->Cell($cols['PaidTill'], 5, '', 1, 0, 'C', true);
        $pdf->Cell($cols['AmtRecvd'], 5, number_format($bAmt, 3), 1, 0, 'R', true);
        $pdf->Cell($cols['NetAmt'],   5, number_format($bNet, 3),  1, 0, 'R', true);
        $remW = array_sum(array_slice(array_values($cols), 13));
        $pdf->Cell($remW, 5, '', 1, 1, 'C', true);

        unset($buildingRows);
      }

      // Grand total
      $subW = array_sum(array_slice(array_values($cols), 0, 9));
      $pdf->SetFillColor(197, 220, 237);
      $pdf->SetFont('Arial', 'B', 7);
      $pdf->Cell($subW, 6, 'Grand Total :', 1, 0, 'R', true);
      $pdf->Cell($cols['TotalDue'], 6, number_format($grandTotal, 3), 1, 0, 'R', true);
      $pdf->Cell($cols['PaidTill'], 6, '', 1, 0, 'C', true);
      $pdf->Cell($cols['AmtRecvd'], 6, number_format($grandAmt, 3), 1, 0, 'R', true);
      $pdf->Cell($cols['NetAmt'],   6, number_format($grandNet, 3),  1, 0, 'R', true);
      $remW = array_sum(array_slice(array_values($cols), 13));
      $pdf->Cell($remW, 6, '', 1, 1, 'C', true);

      $content = $pdf->Output('S');
      return response($content, 200, [
        'Content-Type'        => 'application/pdf',
        'Content-Disposition' => 'attachment; filename="tenant_receivable_v2_' . $date2 . '.pdf"',
      ]);
    } catch (\Throwable $e) {
      return response('PDF Error: ' . $e->getMessage(), 500);
    }
  } else {
    return \Excel::download(
      new TenantReceivableV2Export($data),
      'tenant_receivable_v2_' . $date2 . '.xlsx'
    );
  }
}
/*
 *
 *Tenant receivable v2 ends
 *
 */

/*
 *
 *Tenant Aging Report starts
 *
 */
public function showTenantAgingReport(){
  $managementTypes = ManagementType::active()->get();
  return view('backoffice::reports.tenant_aging_report', compact('managementTypes'));
}

/** Raise memory_limit to $want only when the current limit is lower ('-1' = unlimited stays). */
private function raiseMemoryLimit($want)
{
  $toBytes = function ($v) {
    $v = trim((string) $v);
    $n = (float) $v;
    switch (strtolower(substr($v, -1))) {
      case 'g': $n *= 1024;
      case 'm': $n *= 1024;
      case 'k': $n *= 1024;
    }
    return $n;
  };
  $cur = ini_get('memory_limit');
  if ($cur !== '-1' && $toBytes($cur) < $toBytes($want)) {
    ini_set('memory_limit', $want);
  }
}

public function tenantAgingReportPdf(Request $request){
  \Validator::make($request->all(), ['end_date' => 'required|date', 'download_type' => 'required|in:pdf,excel'])->validate();
  $user         = Auth::user()->username;
  $buildingname = $request['building_name'] ?? '';
  $buildingno   = $request['building_no'] ?? '';
  $tenantname   = $request['tenant_name'] ?? '';
  $managetype   = $request['management_type'] ?? '';
  $are          = $request['are'] ?? '';
  $pdcFilter    = $request['pdc_filter'] ?? ''; // '', 'have' or 'no'
  $date2        = $request['end_date'];
  $downloadType = $request['download_type'];

  $this->raiseMemoryLimit('256M');
  set_time_limit(300);
  // one calculation for the tenant reports (RentDues / RentLedger): dues and receipts up to the date
  $rows = TenantAgingCalculator::rows(TenantAgingCalculator::withoutExcludedBuildings(app(RentDues::class)->forDate($date2, $date2, [
    'building_name'   => $buildingname,
    'building_no'     => $buildingno,
    'tenant_name'     => $tenantname,
    'management_type' => $managetype,
    'are'             => $are,
  ])), $date2);

  // pdc column is '' / 'Full' / 'Partial'; Full and Partial both count as having a PDC
  if ($pdcFilter === 'have') {
    $rows = array_values(array_filter($rows, function ($r) { return trim($r->pdc ?? '') !== ''; }));
  } elseif ($pdcFilter === 'no') {
    $rows = array_values(array_filter($rows, function ($r) { return trim($r->pdc ?? '') === ''; }));
  }
  $pdcLabel = ['have' => 'Have PDC', 'no' => 'No PDC'][$pdcFilter] ?? '';

  // aging split by days overdue; buckets always sum to netamtdue
  $buckets = TenantAgingCalculator::buckets($date2);
  $keys    = array_keys($buckets);

  $data = [
    'rows'    => $rows,
    'buckets' => $buckets,
    'date'    => $date2,
    'user'    => $user,
    'filters' => [
      'building_name'   => $buildingname,
      'building_no'     => $buildingno,
      'tenant_name'     => $tenantname,
      'management_type' => $managetype,
      'are'             => $are,
      'pdc'             => $pdcLabel,
    ],
  ];

  if ($downloadType == 'pdf') {
    try {
      $fmtDate = function($d) { return $d ? date('d/m/Y', strtotime($d)) : ''; };

      require_once base_path('vendor/setasign/fpdf/fpdf.php');

      // Column widths in mm (A4 landscape = 297mm, margins 10 each = 277mm usable)
      $cols = [
        'Sl'      => 8,
        'Tenant'  => 55,
        'AgrmtNo' => 26,
        'Unit'    => 16,
        'Balance' => 24,
      ];
      foreach ($keys as $k) {
        $cols[$k] = 24;
      }
      $totalW = array_sum($cols); // 273

      // Truncate text to fit cell (Arial 7pt ≈ 1.5mm/char)
      $fit = function($text, $w) {
        $max = (int)($w / 1.5);
        return mb_strlen($text) > $max ? mb_substr($text, 0, $max - 1) . '~' : $text;
      };

      $pdf = new \FPDF('L', 'mm', 'A4');
      $pdf->SetAutoPageBreak(true, 10);
      $pdf->SetMargins(10, 10, 10);
      $pdf->AddPage();

      // --- Header ---
      $pdf->SetFont('Arial', 'B', 14);
      $pdf->Cell($totalW, 7, 'Tenant Aging Report as on Date', 0, 1, 'C');
      $pdf->SetFont('Arial', 'B', 11);
      $pdf->Cell($totalW, 6, date('d/m/Y', strtotime($date2)), 0, 1, 'C');
      $pdf->SetFont('Arial', '', 7);
      $pdf->Cell($totalW, 5, 'Generated: ' . date('d/m/Y H:i') . '   User: ' . $user, 0, 1, 'R');

      $filters = [];
      if ($buildingname) $filters[] = 'Building: ' . $buildingname;
      if ($buildingno)   $filters[] = 'Bldg No: '  . $buildingno;
      if ($tenantname)   $filters[] = 'Tenant: '   . $tenantname;
      if ($managetype)   $filters[] = 'Mgmt: '     . $managetype;
      if ($are)          $filters[] = 'ARE: '      . $are;
      if ($pdcLabel)     $filters[] = 'PDC: '      . $pdcLabel;
      if ($filters) {
        $pdf->SetFont('Arial', 'B', 7);
        $pdf->Cell($totalW, 5, implode('   ', $filters), 0, 1, 'L');
      }
      $pdf->Ln(1);

      // --- Table header: two rows, bucket label then its date window ---
      $pdf->SetFillColor(4, 93, 194);
      $pdf->SetTextColor(255, 255, 255);
      $pdf->SetFont('Arial', 'B', 7);
      $pdf->SetLineWidth(0.2);
      $fixedLabels = ['Sl' => 'Sl', 'Tenant' => 'Tenant Name', 'AgrmtNo' => 'Agreement No', 'Unit' => 'Unit', 'Balance' => 'Balance as on'];
      foreach ($fixedLabels as $key => $label) {
        $pdf->Cell($cols[$key], 5, $label, 'LTR', 0, 'C', true);
      }
      foreach ($keys as $k) {
        $pdf->Cell($cols[$k], 5, $buckets[$k]['label'], 'LTR', 0, 'C', true);
      }
      $pdf->Ln();
      $pdf->SetFont('Arial', '', 6);
      foreach ($fixedLabels as $key => $label) {
        $pdf->Cell($cols[$key], 5, $key === 'Balance' ? $fmtDate($date2) : '', 'LBR', 0, 'C', true);
      }
      foreach ($keys as $k) {
        $b = $buckets[$k];
        $range = $b['from'] ? $fmtDate($b['from']) . '-' . $fmtDate($b['to']) : '<= ' . $fmtDate($b['to']);
        $pdf->Cell($cols[$k], 5, $range, 'LBR', 0, 'C', true);
      }
      $pdf->Ln();
      $pdf->SetTextColor(0, 0, 0);

      // --- Group rows by building ---
      $grouped = [];
      foreach ($rows as $row) {
        $grouped[$row->buildingname][] = $row;
      }
      unset($rows);

      $sl         = 0;
      $grandBal   = 0;
      $grandAging = array_fill_keys($keys, 0);
      $even       = false;
      $subW       = $cols['Sl'] + $cols['Tenant'] + $cols['AgrmtNo'] + $cols['Unit'];

      foreach ($grouped as $buildingName => $buildingRows) {
        // Building header row
        $pdf->SetFillColor(160, 201, 242);
        $pdf->SetFont('Arial', 'B', 7);
        $pdf->Cell($totalW, 5, $fit($buildingName, $totalW), 1, 1, 'L', true);

        $bBal   = 0;
        $bAging = array_fill_keys($keys, 0);
        $pdf->SetFont('Arial', '', 7);

        foreach ($buildingRows as $row) {
          $sl++;
          $bBal += $row->netamtdue ?? 0;
          foreach ($keys as $k) {
            $bAging[$k] += $row->aging[$k];
          }

          $even = !$even;
          if ($even) {
            $pdf->SetFillColor(220, 235, 245);
          } else {
            $pdf->SetFillColor(255, 255, 255);
          }

          $pdf->Cell($cols['Sl'],      5, $sl,                                              1, 0, 'C', true);
          $pdf->Cell($cols['Tenant'],  5, $fit($row->tenant_name ?? '', $cols['Tenant']),   1, 0, 'L', true);
          $pdf->Cell($cols['AgrmtNo'], 5, $row->contract_no ?? '',                          1, 0, 'C', true);
          $pdf->Cell($cols['Unit'],    5, $row->unit_code ?? '',                            1, 0, 'C', true);
          $pdf->Cell($cols['Balance'], 5, number_format($row->netamtdue ?? 0, 3),           1, 0, 'R', true);
          foreach ($keys as $k) {
            $pdf->Cell($cols[$k], 5, $row->aging[$k] != 0 ? number_format($row->aging[$k], 3) : '-', 1, 0, 'R', true);
          }
          $pdf->Ln();
        }

        // Building subtotal
        $grandBal += $bBal;
        foreach ($keys as $k) {
          $grandAging[$k] += $bAging[$k];
        }

        $pdf->SetFillColor(232, 244, 252);
        $pdf->SetFont('Arial', 'B', 7);
        $pdf->Cell($subW, 5, 'Total :', 1, 0, 'R', true);
        $pdf->Cell($cols['Balance'], 5, number_format($bBal, 3), 1, 0, 'R', true);
        foreach ($keys as $k) {
          $pdf->Cell($cols[$k], 5, number_format($bAging[$k], 3), 1, 0, 'R', true);
        }
        $pdf->Ln();

        unset($buildingRows);
      }

      // Grand total
      $pdf->SetFillColor(197, 220, 237);
      $pdf->SetFont('Arial', 'B', 7);
      $pdf->Cell($subW, 6, 'Grand Total :', 1, 0, 'R', true);
      $pdf->Cell($cols['Balance'], 6, number_format($grandBal, 3), 1, 0, 'R', true);
      foreach ($keys as $k) {
        $pdf->Cell($cols[$k], 6, number_format($grandAging[$k], 3), 1, 0, 'R', true);
      }
      $pdf->Ln();

      $content = $pdf->Output('S');
      return response($content, 200, [
        'Content-Type'        => 'application/pdf',
        'Content-Disposition' => 'attachment; filename="tenant_aging_' . $date2 . '.pdf"',
      ]);
    } catch (\Throwable $e) {
      return response('PDF Error: ' . $e->getMessage(), 500);
    }
  } else {
    return \Excel::download(
      new TenantAgingExport($data),
      'tenant_aging_' . $date2 . '.xlsx'
    );
  }
}
/*
 *
 *Tenant Aging Report ends
 *
 */

/*
 *
 *Legal Receivable v2 starts
 *
 */
public function showLegalReceivablesReportV2(){
  $managementTypes = ManagementType::active()->get();
  return view('backoffice::Reports.legal_receivables_report_v2', compact('managementTypes'));
}

/**
 * Legal Receivable V2 rows: every legal case owing on $date (rent and receipts up to it,
 * net of legal waivers), in the report's field names, sorted by building, unit and contract.
 */
public function legalReceivableRows($date, array $filters)
{
  $rentDues = app(RentDues::class);
  $dues = $rentDues->forDate($date, $date, array_merge($filters, ['legal_only' => 1]));
  $owing = array_keys(array_filter($dues, function ($d) { return $d->ledger['balance'] > 0; }));
  return ReceivableReportRows::build($dues, $rentDues->details($owing));
}

public function legalReceivablesReportPdfV2(Request $request){
  \Validator::make($request->all(), ['end_date' => 'required|date', 'download_type' => 'required|in:pdf,excel'])->validate();
  $user         = Auth::user()->username;
  $buildingname = $request['building_name'] ?? '';
  $buildingno   = $request['building_no'] ?? '';
  $tenantname   = $request['tenant_name'] ?? '';
  $managetype   = $request['management_type'] ?? '';
  $are          = $request['are'] ?? '';
  $date2        = $request['end_date'];
  $downloadType = $request['download_type'];

  $logoPath   = public_path('img/logo_pdf.jpg');
  $logo       = 'data:image/jpeg;base64,' . base64_encode(file_get_contents($logoPath));

  $this->raiseMemoryLimit('256M');
  set_time_limit(300);
  // same calculation as Tenant Receivable V2 (RentDues / RentLedger), legal cases only (user, 01/11/2026);
  // the old legalrentreceivable*_v2 functions dropped contracts whose only receipt was a deposit
  $rows = $this->legalReceivableRows($date2, [
    'building_name'   => $buildingname,
    'building_no'     => $buildingno,
    'tenant_name'     => $tenantname,
    'management_type' => $managetype,
    'are'             => $are,
  ]);

  $data = [
    'rows'    => $rows,
    'date'    => $date2,
    'user'    => $user,
    'logo'    => $logo,
    'filters' => [
      'building_name'   => $buildingname,
      'building_no'     => $buildingno,
      'tenant_name'     => $tenantname,
      'management_type' => $managetype,
      'are'             => $are,
    ],
  ];

  if ($downloadType == 'pdf') {
    ini_set('memory_limit', '256M');
    set_time_limit(300);
    try {
      $fmtDate = function($d) { return $d ? date('d/m/Y', strtotime($d)) : ''; };

      require_once base_path('vendor/setasign/fpdf/fpdf.php');

      $cols = [
        'Sl'       => 7,
        'Tenant'   => 38,
        'AgrmtNo'  => 26,
        'Unit'     => 14,
        'RentPM'   => 18,
        'From'     => 18,
        'To'       => 18,
        'PayMode'  => 20,
        'LastRecv' => 18,
        'TotalDue' => 20,
        'PaidTill' => 18,
        'AmtRecvd' => 20,
        'NetAmt'   => 20,
        'Contact'  => 20,
        'PDC'      => 10,
        'ChqClose' => 13,
        'ContName' => 34,
        'MgmtType' => 20,
        'AREName'  => 28,
      ];
      $totalW = array_sum($cols);

      $fit = function($text, $w) {
        $max = (int)($w / 1.35);
        return mb_strlen($text) > $max ? mb_substr($text, 0, $max - 1) . '~' : $text;
      };

      $pdf = new \FPDF('L', 'mm', 'A3');
      $pdf->SetAutoPageBreak(true, 10);
      $pdf->SetMargins(10, 10, 10);
      $pdf->AddPage();
      $pdf->SetFont('Arial', '', 8);

      $pdf->SetFont('Arial', 'B', 14);
      $pdf->Cell($totalW, 7, 'Legal Rent Receivable as on Date', 0, 1, 'C');
      $pdf->SetFont('Arial', 'B', 11);
      $pdf->Cell($totalW, 6, date('d/m/Y', strtotime($date2)), 0, 1, 'C');
      $pdf->SetFont('Arial', '', 7);
      $pdf->Cell($totalW, 5, 'Generated: ' . date('d/m/Y H:i') . '   User: ' . $user, 0, 1, 'R');

      $filters = [];
      if ($buildingname) $filters[] = 'Building: ' . $buildingname;
      if ($buildingno)   $filters[] = 'Bldg No: '  . $buildingno;
      if ($tenantname)   $filters[] = 'Tenant: '   . $tenantname;
      if ($managetype)   $filters[] = 'Mgmt: '     . $managetype;
      if ($are)          $filters[] = 'ARE: '      . $are;
      if ($filters) {
        $pdf->SetFont('Arial', 'B', 7);
        $pdf->Cell($totalW, 5, implode('   ', $filters), 0, 1, 'L');
      }
      $pdf->Ln(1);

      $pdf->SetFillColor(4, 93, 194);
      $pdf->SetTextColor(255, 255, 255);
      $pdf->SetFont('Arial', 'B', 6);
      $pdf->SetLineWidth(0.2);
      foreach ($cols as $label => $w) {
        $pdf->Cell($w, 6, $label, 1, 0, 'C', true);
      }
      $pdf->Ln();
      $pdf->SetTextColor(0, 0, 0);

      $grouped = [];
      foreach ($rows as $row) {
        $grouped[$row->buildingname][] = $row;
      }
      unset($rows);

      $sl = 0;
      $grandTotal = $grandAmt = $grandNet = 0;
      $even = false;

      foreach ($grouped as $buildingName => $buildingRows) {
        $pdf->SetFillColor(160, 201, 242);
        $pdf->SetFont('Arial', 'B', 7);
        $pdf->Cell($totalW, 5, $fit($buildingName, $totalW), 1, 1, 'L', true);

        $bTotal = $bAmt = $bNet = 0;
        $pdf->SetFont('Arial', '', 6);

        foreach ($buildingRows as $row) {
          $sl++;
          $bTotal += $row->totaldue        ?? 0;
          $bAmt   += $row->amount_received ?? 0;
          $bNet   += $row->netamtdue       ?? 0;

          $even = !$even;
          if ($even) {
            $pdf->SetFillColor(220, 235, 245);
          } else {
            $pdf->SetFillColor(255, 255, 255);
          }

          $cells = [
            'Sl'       => [$sl,                                                          'C'],
            'Tenant'   => [$fit($row->tenant_name    ?? '', $cols['Tenant']),             'L'],
            'AgrmtNo'  => [$row->contract_no    ?? '',                                   'C'],
            'Unit'     => [$row->unit_code       ?? '',                                   'C'],
            'RentPM'   => [number_format($row->rentper_month ?? 0, 3),                   'R'],
            'From'     => [$fmtDate($row->start_date),                                   'C'],
            'To'       => [$fmtDate($row->end_date),                                     'C'],
            'PayMode'  => [$fit($row->paymentmode ?? '', $cols['PayMode']),               'C'],
            'LastRecv' => [$fmtDate($row->receipt_date),                                 'C'],
            'TotalDue' => [number_format($row->totaldue        ?? 0, 3),                 'R'],
            'PaidTill' => [$fmtDate($row->lastpaid_till),                                'C'],
            'AmtRecvd' => [number_format($row->amount_received ?? 0, 3),                 'R'],
            'NetAmt'   => [number_format($row->netamtdue       ?? 0, 3),                 'R'],
            'Contact'  => [$row->contact_no     ?? '',                                   'C'],
            'PDC'      => [$row->pdc             ?? '',                                   'C'],
            'ChqClose' => [$row->pdc_closed      ?? '',                                   'C'],
            'ContName' => [$fit($row->contact_person  ?? '', $cols['ContName']),          'L'],
            'MgmtType' => [$fit($row->management_type ?? '', $cols['MgmtType']),          'C'],
            'AREName'  => [$fit($row->employee_name   ?? '', $cols['AREName']),           'L'],
          ];
          foreach ($cells as $key => [$val, $align]) {
            $pdf->Cell($cols[$key], 5, $val, 1, 0, $align, true);
          }
          $pdf->Ln();
        }

        $grandTotal += $bTotal;
        $grandAmt   += $bAmt;
        $grandNet   += $bNet;

        $subW = array_sum(array_slice(array_values($cols), 0, 9));
        $pdf->SetFillColor(232, 244, 252);
        $pdf->SetFont('Arial', 'B', 6);
        $pdf->Cell($subW, 5, 'Total :', 1, 0, 'R', true);
        $pdf->Cell($cols['TotalDue'], 5, number_format($bTotal, 3), 1, 0, 'R', true);
        $pdf->Cell($cols['PaidTill'], 5, '', 1, 0, 'C', true);
        $pdf->Cell($cols['AmtRecvd'], 5, number_format($bAmt, 3), 1, 0, 'R', true);
        $pdf->Cell($cols['NetAmt'],   5, number_format($bNet, 3),  1, 0, 'R', true);
        $remW = array_sum(array_slice(array_values($cols), 13));
        $pdf->Cell($remW, 5, '', 1, 1, 'C', true);

        unset($buildingRows);
      }

      $subW = array_sum(array_slice(array_values($cols), 0, 9));
      $pdf->SetFillColor(197, 220, 237);
      $pdf->SetFont('Arial', 'B', 7);
      $pdf->Cell($subW, 6, 'Grand Total :', 1, 0, 'R', true);
      $pdf->Cell($cols['TotalDue'], 6, number_format($grandTotal, 3), 1, 0, 'R', true);
      $pdf->Cell($cols['PaidTill'], 6, '', 1, 0, 'C', true);
      $pdf->Cell($cols['AmtRecvd'], 6, number_format($grandAmt, 3), 1, 0, 'R', true);
      $pdf->Cell($cols['NetAmt'],   6, number_format($grandNet, 3),  1, 0, 'R', true);
      $remW = array_sum(array_slice(array_values($cols), 13));
      $pdf->Cell($remW, 6, '', 1, 1, 'C', true);

      $content = $pdf->Output('S');
      return response($content, 200, [
        'Content-Type'        => 'application/pdf',
        'Content-Disposition' => 'attachment; filename="legal_receivable_v2_' . $date2 . '.pdf"',
      ]);
    } catch (\Throwable $e) {
      return response('PDF Error: ' . $e->getMessage(), 500);
    }
  } else {
    return \Excel::download(
      new LegalReceivableV2Export($data),
      'legal_receivable_v2_' . $date2 . '.xlsx'
    );
  }
}
/*
 *
 *Legal Receivable v2 ends
 *
 */

/*
 *
 *Cheque Return starts
 *
 */
public function showchequeReturnReport(){
  $buildings = Building::active()->get();
  $employees = employee::whereHas('user', function ($query){
    $query->active()->whereHas('Are', function ($query){
      $query->whereHas('buildingNamesExist');
    });
  })->get();
  return view('backoffice::reports.cheque_return_report',compact('buildings','employees'));
}

public function chequeReturnReportPdf(Request $request){


 $db = config('report.database');
 $username = Auth::user()->username;
 $building =  $request['building_name'];
 if(!empty($building)){
  $building_name = Building::where('id',$building)->first()->building_name;
 }
 else{
  $building_name = '';
 }
 $employee =  $request['are'];
 if(!empty($employee)){
  $employee_name = Employee::where('id',$employee)->first()->employee_name;
 }
 else{
  $employee_name = '';
 }
 $Date1 =  $request['start_date'];
 $Date2 =  $request['end_date'];
 $logo = getLogoPath();
 $jasper = new JasperPHP;
     //dd($tenant_code);
 if(isset($request->download_type)){

  if($request->download_type == 'pdf'){

    if(!empty($Date1) && !empty($Date2) && empty($building_name) && empty($employee_name)){ //Mandotory

// Compile a JRXML to Jasper
/*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/cheque_return_statement.jrxml'))->execute();
print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
$r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/cheque_return_statement.jrxml'),false,array('pdf'),array("username" => $username,"building_name" => $building_name,"employee_name" => $employee_name,"Date1" => $Date1,"Date2" => $Date2,"logo" => $logo),$db)->execute();
$file= getReportUrl()."vendor/cossou/jasperphp/examples/cheque_return_statement.pdf";
return redirect()->away($file);
print_r($r);
}else{
  // Compile a JRXML to Jasper
/*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/cheque_return_statement_compo.jrxml'))->execute();
print_r($a);*/
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
$r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/cheque_return_statement_compo.jrxml'),false,array('pdf'),array("username" => $username,"building_name" => $building_name,"employee_name" => $employee_name,"Date1" => $Date1,"Date2" => $Date2,"logo" => $logo),$db)->execute();
$file= getReportUrl()."vendor/cossou/jasperphp/examples/cheque_return_statement_compo.pdf";
return redirect()->away($file);
print_r($r);
}  
}else{

   if(!empty($Date1) && !empty($Date2) && empty($building_name) && empty($employee_name)){ //Mandotory
/*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/cheque_return_statement_excel.jrxml'))->execute();
print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
$r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/cheque_return_statement_excel.jrxml'),false,array('xlsx'),array("username" => $username,"building_name" => $building_name,"employee_name" => $employee_name,"Date1" => $Date1,"Date2" => $Date2,"logo" => $logo),$db)->execute();
$file1= getReportUrl()."vendor/cossou/jasperphp/examples/cheque_return_statement_excel.xlsx";
    return redirect()->away($file1);
  }else{
   /* $a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/cheque_return_statement_excel_compo.jrxml'))->execute();
print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
$r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/cheque_return_statement_excel_compo.jrxml'),false,array('xlsx'),array("username" => $username,"building_name" => $building_name,"employee_name" => $employee_name,"Date1" => $Date1,"Date2" => $Date2,"logo" => $logo),$db)->execute();
$file1= getReportUrl()."vendor/cossou/jasperphp/examples/cheque_return_statement_excel_compo.xlsx";
    return redirect()->away($file1);
  }
}
}  
}

/*
 *
 *Cheque Return  ends
 *
 */

/*
 *
 *Unit Take Over Status(From------To------) starts
 *
 */
public function showUnitTakeoverReport(){
  return view('backoffice::reports.unit_takeover_report');
}
public function unitTakeoverReportPdf(Request $request){
 $db = config('report.database');
 $username = Auth::user()->username;
 $building_name =  $request['building_name'];
 $Date1 =  $request['start_date'];
 $Date2 =  $request['end_date'];
 $Date3 =  $request['handover_date'];

 $logo = getLogoPath();
 $jasper = new JasperPHP;
     //dd($tenant_code);

 if(isset($request->download_type)){

  if($request->download_type == 'pdf'){

    if(!empty($Date1) && !empty($Date2) && empty($building_name) && empty($Date3)){ //Mandotory
// Compile a JRXML to Jasper
/*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/unit_take_over_status_date.jrxml'))->execute();
print_r($a);*/
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
$r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/unit_take_over_status_date.jrxml'),false,array('pdf'),array("username" => $username,"building_name" => $building_name,"Date1" => $Date1,"Date2" => $Date2,"logo" => $logo),$db)->execute();

$file= getReportUrl()."vendor/cossou/jasperphp/examples/unit_take_over_status_date.pdf";
return redirect()->away($file);
print_r($r);  
}
else if(!empty($Date1) && !empty($Date2) && empty(!$building_name) && empty($Date3)){
// Compile a JRXML to Jasper
/*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/unit_take_over_status_compo.jrxml'))->execute();
print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
$r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/unit_take_over_status_compo.jrxml'),false,array('pdf'),array("username" => $username,"building_name" => $building_name,"Date1" => $Date1,"Date2" => $Date2,"logo" => $logo),$db)->execute();

$file= getReportUrl()."vendor/cossou/jasperphp/examples/unit_take_over_status_compo.pdf";
return redirect()->away($file);
print_r($r);
}
else{
  // Compile a JRXML to Jasper
/*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/unit_take_over_status_compo.jrxml'))->execute();
print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
$r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/unit_take_over_status_compo.jrxml'),false,array('pdf'),array("username" => $username,"building_name" => $building_name,"Date1" => $Date1,"Date2" => $Date2,"Date3" => $Date3,"logo" => $logo),$db)->execute();

$file= getReportUrl()."vendor/cossou/jasperphp/examples/unit_take_over_status_compo.pdf";
return redirect()->away($file);
print_r($r);
}
}else{

  if(!empty($Date1) && !empty($Date2) && empty($building_name) && empty($Date3)){ //Mandotory
/*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/unit_take_over_status_excel_date.jrxml'))->execute();
print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
$r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/unit_take_over_status_excel_date.jrxml'),false,array('xlsx'),array("username" => $username,"building_name" => $building_name,"Date1" => $Date1,"Date2" => $Date2,"logo" => $logo),$db)->execute();

$file1= getReportUrl()."vendor/cossou/jasperphp/examples/unit_take_over_status_excel_date.xlsx";
return redirect()->away($file1);
}else if(!empty($Date1) && !empty($Date2) && empty(!$building_name) && empty($Date3)){
  /*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/unit_take_over_status_excel_compo.jrxml'))->execute();
    print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
    $r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/unit_take_over_status_excel_compo.jrxml'),false,array('xlsx'),array("username" => $username,"building_name" => $building_name,"Date1" => $Date1,"Date2" => $Date2,"logo" => $logo),$db)->execute();

    $file1= getReportUrl()."vendor/cossou/jasperphp/examples/unit_take_over_status_excel_compo.xlsx";
    return redirect()->away($file1);
  }
else{
    /*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/unit_take_over_status_excel_compo.jrxml'))->execute();
    print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
    $r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/unit_take_over_status_excel_compo.jrxml'),false,array('xlsx'),array("username" => $username,"building_name" => $building_name,"Date1" => $Date1,"Date2" => $Date2,"Date3" => $Date3,"logo" => $logo),$db)->execute();

    $file1= getReportUrl()."vendor/cossou/jasperphp/examples/unit_take_over_status_excel_compo.xlsx";
    return redirect()->away($file1);
  }
}
}
}
/*
 *
 *Unit Take Over Status(From------To------) ends
 *
 */
 /*
 *
 *Legal Case of (Month, year) starts
 *
 */
 public function showLegalCaseReport(){
  return view('backoffice::reports.legal_case_report');
}
public function legalCaseReportPdf(Request $request){
 $db = config('report.database');
 $user = Auth::user()->username;
 $Date1 =  $request['start_date'];
 $Date2 =  $request['end_date'];
 $logo = getLogoPath();
 $jasper = new JasperPHP;
     //dd($tenant_code);
 if(isset($request->download_type)){

  if($request->download_type == 'pdf'){

// Compile a JRXML to Jasper
/*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/legal_case.jrxml'))->execute();
print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
$r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/legal_case.jrxml'),false,array('pdf'),array("user" => $user,"Date1" => $Date1,"Date2" => $Date2,"logo" => $logo),$db)->execute();

//$file= base_path(). "/vendor/cossou/jasperphp/examples/legal_case.pdf";
//return response()->file($file); 


$file= getReportUrl()."vendor/cossou/jasperphp/examples/legal_case.pdf";
       // dd($file);
return redirect()->away($file);
print_r($r);  
}
else{
/*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/legal_case_excel.jrxml'))->execute();
print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
$r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/legal_case_excel.jrxml'),false,array('xlsx'),array("user" => $user,"Date1" => $Date1,"Date2" => $Date2,"logo" => $logo),$db)->execute();

$file1= getReportUrl()."vendor/cossou/jasperphp/examples/legal_case_excel.xlsx";
    return redirect()->away($file1);  
}
}  
}
/*
 *
 *Legal Case of (Month, year) ends
 *
 */
public function buildingNoReportAutocompleteCode(Request $request){
  $key = $request->term;

  $building =   Building::active()
  ->whereHas('tenantContract', function ($query)use($request) {
    $query->where('tenant_contract_status',1);
  })->where('building_no', 'ILIKE', '%'.$key.'%')
  ->select('id AS ids',DB::raw("CONCAT(building_no) as value"))
  ->get();
  return $building ;
}
/*
*
*Tenant Company starts
*/
public function tenantCompanyAutocompleteCode(Request $request){
  $key = $request->term;

  $tenant =   Tenant::where('tenant_type_id',2)->active()
  ->whereHas('tenantContracts', function ($query)use($request) {
    $query->where('tenant_contract_status',1);
  })->where('tenant_name', 'ILIKE', '%'.$key.'%')
  ->select('id AS ids',DB::raw("CONCAT(tenant_name) as value"))
  ->get();
  return $tenant ;
}
/*
*
*Tenant Company starts
*/

/*
*
*Tenant Code Company starts
*/
public function tenantCodeCompanyAutocompleteCode(Request $request){
  $key = $request->term;

  $tenant =   Tenant::where('tenant_type_id',2)->active()
  ->whereHas('tenantContracts', function ($query)use($request) {
    $query->where('tenant_contract_status',1);
  })->where('tenant_code', 'ILIKE', '%'.$key.'%')
  ->select('id AS ids',DB::raw("CONCAT(tenant_code) as value"))
  ->get();
  return $tenant ;
}
/*
*
*Tenant Code Company starts
*/
/*
 *
 *Rental Income starts
 *
 */
public function showRentalIncomeReport(){
  $buildings = Building::where('management_id','=',1)->active()->orderBy('building_name','asc')->get();
  // $buildings = Building::active()->orderBy('building_name','asc')
  // ->get();
  return view('backoffice::reports.rental_income_report',compact('buildings'));
}
public function rentalIncomeReportPdf(Request $request){
 $db = config('report.database');
 $user = Auth::user()->username;
 $Date1 =  $request['start_date'];
 $Date2 =  $request['end_date'];
 $building =  $request['building_name'];
 if(!empty($building)){
  $building_name = Building::where('id',$building)->first()->building_name;
}
else{
  $building_name = '';
}
 $logo = getLogoPath();
 $jasper = new JasperPHP;
     //dd($tenant_code);
if(isset($request->download_type)){

    if($request->download_type == 'pdf'){

       if(!empty($Date1) && !empty($Date2) && empty($building_name)){ //Mandotory
// Compile a JRXML to Jasper
/*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/Rental_Income.jrxml'))->execute();
print_r($a);*/
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
       $r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/Rental_Income.jrxml'),false,array('pdf'),array("user" => $user,"Date1" => $Date1,"Date2" => $Date2,"logo" => $logo),$db)->execute();
 
  $file= getReportUrl()."vendor/cossou/jasperphp/examples/Rental_Income.pdf";
return redirect()->away($file);
     //  print_r($r);
     }
       else{
        // Compile a JRXML to Jasper
/* $a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/Rental_Income_Compo.jrxml'))->execute();
print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
      $r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/Rental_Income_Compo.jrxml'),false,array('pdf'),array("user" => $user,"Date1" => $Date1,"Date2" => $Date2,"building_name" => $building_name,"logo" => $logo),$db)->execute();
     
     $file= getReportUrl()."vendor/cossou/jasperphp/examples/Rental_Income_Compo.pdf";
return redirect()->away($file);
      // print_r($r);
       }
   }else{

    if(!empty($Date1) && !empty($Date2) && empty($building_name)){ //Mandotory
/*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/Rental_Income_Excel.jrxml'))->execute();
print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
       $r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/Rental_Income_Excel.jrxml'),false,array('xlsx'),array("user" => $user,"Date1" => $Date1,"Date2" => $Date2,"building_name" => $building_name,"logo" => $logo),$db)->execute();

       $file1= getReportUrl()."vendor/cossou/jasperphp/examples/Rental_Income_Excel.xlsx";
    return redirect()->away($file1);
  }else{
      /*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/Rental_Income_Excel_Compo.jrxml'))->execute();
print_r($a);*/ 
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
     $r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/Rental_Income_Excel_Compo.jrxml'),false,array('xlsx'),array("user" => $user,"Date1" => $Date1,"Date2" => $Date2,"building_name" => $building_name,"logo" => $logo),$db)->execute();

       $file1= getReportUrl()."vendor/cossou/jasperphp/examples/Rental_Income_Excel_Compo.xlsx";
    return redirect()->away($file1);
   }
  }
}   
}

/*
 *
 *Rental Income ends
 *
 */

/*
 *
 *Expense Details starts
 *
 */
public function showExpenseDetailsReport(){
  $buildings = Building::active()->orderBy('building_name','asc')
  ->get();
  return view('backoffice::reports.expense_details_report',compact('buildings'));
}
public function expenseDetailsReportPdf(Request $request){
 $db = config('report.database');
 $user = Auth::user()->username;
 $Date1 =  $request['start_date'];
 $Date2 =  $request['end_date'];
 $building =  $request['building_name'];
 if(!empty($building)){
  $building_name = Building::where('id',$building)->first()->building_name;
}
else{
  $building_name = '';
}
 $logo = getLogoPath();
 $jasper = new JasperPHP;
     //dd($tenant_code);
 if(isset($request->report_type)){

  if($request->report_type == 1){

if(isset($request->download_type)){

    if($request->download_type == 'pdf'){

       if(!empty($Date1) && !empty($Date2) && empty($building_name)){ //Mandotory
// Compile a JRXML to Jasper
/* $a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/Expense_Details_Summary.jrxml'))->execute();
print_r($a);*/
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
      $r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/Expense_Details_Summary.jrxml'),false,array('pdf'),array("user" => $user,"Date1" => $Date1,"Date2" => $Date2,"building_name" => $building_name,"logo" => $logo),$db)->execute();
 
  $file= getReportUrl()."vendor/cossou/jasperphp/examples/Expense_Details_Summary.pdf";
return redirect()->away($file);
      // print_r($r);
     }
       else{
        // Compile a JRXML to Jasper
/*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/Expense_Details_Summary_Compo.jrxml'))->execute();
print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
       $r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/Expense_Details_Summary_Compo.jrxml'),false,array('pdf'),array("user" => $user,"Date1" => $Date1,"Date2" => $Date2,"building_name" => $building_name,"logo" => $logo),$db)->execute();
     
     $file= getReportUrl()."vendor/cossou/jasperphp/examples/Expense_Details_Summary_Compo.pdf";
return redirect()->away($file);
      // print_r($r);
       }
   }else{

    if(!empty($Date1) && !empty($Date2) && empty($building_name)){ //Mandotory
/*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/Expense_Details_Summary_Excel.jrxml'))->execute();
print_r($a);*/ 
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
       $r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/Expense_Details_Summary_Excel.jrxml'),false,array('xlsx'),array("user" => $user,"Date1" => $Date1,"Date2" => $Date2,"building_name" => $building_name,"logo" => $logo),$db)->execute();

       $file1= getReportUrl()."vendor/cossou/jasperphp/examples/Expense_Details_Summary_Excel.xlsx";
    return redirect()->away($file1);
  }else{
  /*  $a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/Expense_Details_Summary_Excel_Compo.jrxml'))->execute();
print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
       $r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/Expense_Details_Summary_Excel_Compo.jrxml'),false,array('xlsx'),array("user" => $user,"Date1" => $Date1,"Date2" => $Date2,"building_name" => $building_name,"logo" => $logo),$db)->execute();

       $file1= getReportUrl()."vendor/cossou/jasperphp/examples/Expense_Details_Summary_Excel_Compo.xlsx";
    return redirect()->away($file1);
   }
  }
}
}else{
  if(isset($request->download_type)){

    if($request->download_type == 'pdf'){

       if(!empty($Date1) && !empty($Date2) && empty($building_name)){ //Mandotory
// Compile a JRXML to Jasper
/*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/Expense_Details.jrxml'))->execute();
print_r($a);*/
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
       $r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/Expense_Details.jrxml'),false,array('pdf'),array("user" => $user,"Date1" => $Date1,"Date2" => $Date2,"building_name" => $building_name,"logo" => $logo),$db)->execute();
 
  $file= getReportUrl()."vendor/cossou/jasperphp/examples/Expense_Details.pdf";
return redirect()->away($file);
      // print_r($r);
     }
       else{
        // Compile a JRXML to Jasper
 /*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/Expense_Details_Compo.jrxml'))->execute();
print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
      $r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/Expense_Details_Compo.jrxml'),false,array('pdf'),array("user" => $user,"Date1" => $Date1,"Date2" => $Date2,"building_name" => $building_name,"logo" => $logo),$db)->execute();
     
     $file= getReportUrl()."vendor/cossou/jasperphp/examples/Expense_Details_Compo.pdf";
return redirect()->away($file);
       print_r($r);
       }
   }else{

    if(!empty($Date1) && !empty($Date2) && empty($building_name)){ //Mandotory
/*$a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/Expense_Details_Excel.jrxml'))->execute();
print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
       $r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/Expense_Details_Excel.jrxml'),false,array('xlsx'),array("user" => $user,"Date1" => $Date1,"Date2" => $Date2,"building_name" => $building_name,"logo" => $logo),$db)->execute();

       $file1= getReportUrl()."vendor/cossou/jasperphp/examples/Expense_Details_Excel.xlsx";
    return redirect()->away($file1);
  }else{
   /* $a=JasperPHP::compile(base_path('/vendor/cossou/jasperphp/examples/Expense_Details_Excel_Compo.jrxml'))->execute();
print_r($a); */
// Process a Jasper file to PDF and RTF (you can use directly the .jrxml)
       $r=JasperPHP::process(base_path('/vendor/cossou/jasperphp/examples/Expense_Details_Excel_Compo.jrxml'),false,array('xlsx'),array("user" => $user,"Date1" => $Date1,"Date2" => $Date2,"building_name" => $building_name,"logo" => $logo),$db)->execute();

       $file1= getReportUrl()."vendor/cossou/jasperphp/examples/Expense_Details_Excel_Compo.xlsx";
    return redirect()->away($file1);
   }
  }
}
}
}   
}

/*
 *
 *Expense Details ends
 *
 */

/*
 *
 * Expense Details v2 starts (same report logic as v1, no JasperPHP/Java dependency -
 * uses \FPDF directly for PDF, same as Tenant Receivable v2 / Legal Receivable v2)
 *
 */

public function showExpenseDetailsReportV2(){
  $buildings = Building::active()->orderBy('building_name','asc')->get();
  // expense heads (4xxx) used on General Ledger debit lines, for the Account Head filter
  $glHeads = DB::select("SELECT DISTINCT ac.acc_code_val, ac.acc_code_desc
      FROM general_ledgers gl
      JOIN general_ledger_dim gld ON gld.general_ledger_id = gl.id
      JOIN acc_codes ac ON ac.id = gld.account_id
      WHERE gld.debit_amt <> '0' AND gl.deleted_at IS NULL
        AND (ac.acc_code_val::text LIKE '4%' OR ac.acc_code_val IN (" . implode(',', NormalManagementConsolidateSheet::AMC_CODES) . "))
      ORDER BY ac.acc_code_val");
  return view('backoffice::reports.expense_details_report_v2', compact('buildings', 'glHeads'));
}

/**
 * Same UNION query as the v1 Jasper templates (Expense_Details*.jrxml), ported
 * to PHP. Kept as two distinct branches on purpose: the unfiltered query derives
 * debit_amt via a case/vsr join (matches Expense_Details.jrxml / Expense_Details_Summary.jrxml),
 * while the building-filtered query uses mid.debit_amt directly (matches the
 * _Compo.jrxml variants) - this is how the original reports already behave.
 */
private function expenseDetailsV2Query($date1, $date2, $buildingName, $expenseType = '', $glHead = '')
{
  // expense heads: 4xxx plus the AMC accounts (22307/22308/22309, from 04/10/2026), which are not 4xxx
  $headFilter = "(acc_code_val::text ~~ '4%' OR acc_code_val IN (" . implode(',', NormalManagementConsolidateSheet::AMC_CODES) . "))";
  // "All": maintenance invoices + General Ledger. In-house / Subcontractor: maintenance-invoice
  // rows of that type only. General Ledger ('gl'): GL rows only.
  $expenseTypeFilter = '';
  $params = [];
  if ($expenseType === 'inhouse' || $expenseType === 'subcontractor') {
    $expenseTypeFilter = " AND a.expense_type = ?";
    $params[] = $expenseType === 'inhouse' ? 'In-house' : 'Subcontractor';
  } elseif ($expenseType === 'gl') {
    $expenseTypeFilter = " AND a.source = 'GL'";
    // General Ledger only: optionally one account head (e.g. 41102 Municipal Tax)
    if ((string) $glHead !== '') {
      $expenseTypeFilter .= " AND a.acc_code_val::text = ?";
      $params[] = (string) $glHead;
    }
  }

  if ($buildingName === '') {
    $sql = "
      SELECT DISTINCT invoice_desc, id, building_name, acc_code_val, acc_code_desc,
             maintenance_invoice_date, maintenance_invoice_no, maintenance_invoice_desc,
             maintenance_invoice_refer_no, debit_amt::float, source, expense_type
      FROM (
        SELECT mid.invoice_desc, mi.id, b.building_name, ac.acc_code_val, ac.acc_code_desc,
               mi.maintenance_invoice_date, mi.maintenance_invoice_no, mi.maintenance_invoice_desc,
               mi.maintenance_invoice_refer_no,
               CASE WHEN vsr.total_charge IS NULL THEN mi.maintenance_invoice_refer_amt::numeric ELSE vsr.total_charge END AS debit_amt,
               'MI' AS source,
               CASE WHEN mid.service_report_id IS NOT NULL THEN 'In-house' ELSE 'Subcontractor' END AS expense_type
        FROM maintenance_invoices mi
        RIGHT JOIN maintenance_invoice_details mid ON mid.maintenance_invoice_id = mi.id
        LEFT JOIN view_complaint_service_report_details_test vsr ON vsr.service_report_no = mid.invoice_desc
        RIGHT JOIN acc_codes ac ON ac.id = mid.ac_codes_id
        INNER JOIN buildings b ON b.id = mid.building_id
        WHERE mid.debit_amt <> '0' AND deleted_at IS NULL

        UNION ALL

        SELECT gld.description, gl.id, b.building_name, ac.acc_code_val, ac.acc_code_desc, gl.doc_date,
               gl.voucher_no, gl.general_ledger_desc, gl.jv_refer_no, gld.debit_amt::float,
               'GL' AS source, NULL AS expense_type
        FROM general_ledgers gl
        LEFT JOIN general_ledger_dim gld ON gld.general_ledger_id = gl.id
        LEFT JOIN acc_codes ac ON ac.id = gld.account_id
        INNER JOIN buildings b ON b.id = gld.building_id
        WHERE gld.debit_amt <> '0' AND deleted_at IS NULL
      ) a
      WHERE {$headFilter} AND (a.maintenance_invoice_date BETWEEN ? AND ?){$expenseTypeFilter}
      ORDER BY acc_code_val, maintenance_invoice_no
    ";
    return DB::select($sql, array_merge([$date1, $date2], $params));
  }

  $sql = "
    SELECT DISTINCT invoice_desc, id, building_name, acc_code_val, acc_code_desc,
           maintenance_invoice_date, maintenance_invoice_no, maintenance_invoice_desc,
           maintenance_invoice_refer_no, debit_amt::float, source, expense_type
    FROM (
      SELECT mid.invoice_desc, mi.id, b.building_name, ac.acc_code_val, ac.acc_code_desc,
             mi.maintenance_invoice_date, mi.maintenance_invoice_no, mi.maintenance_invoice_desc,
             mi.maintenance_invoice_refer_no,
             mid.debit_amt::float AS debit_amt,
             'MI' AS source,
             CASE WHEN mid.service_report_id IS NOT NULL THEN 'In-house' ELSE 'Subcontractor' END AS expense_type
      FROM maintenance_invoices mi
      INNER JOIN maintenance_invoice_details mid ON mid.maintenance_invoice_id = mi.id
      RIGHT JOIN acc_codes ac ON ac.id = mid.ac_codes_id
      INNER JOIN buildings b ON b.id = mid.building_id
      WHERE mid.debit_amt <> '0' AND deleted_at IS NULL

      UNION

      SELECT gld.description, gl.id, b.building_name, ac.acc_code_val, ac.acc_code_desc, gl.doc_date,
             gl.voucher_no, gl.general_ledger_desc, gl.jv_refer_no, gld.debit_amt::float,
             'GL' AS source, NULL AS expense_type
      FROM general_ledgers gl
      LEFT JOIN general_ledger_dim gld ON gld.general_ledger_id = gl.id
      LEFT JOIN acc_codes ac ON ac.id = gld.account_id
      INNER JOIN buildings b ON b.id = gld.building_id
      WHERE gld.debit_amt <> '0' AND deleted_at IS NULL
    ) a
    WHERE {$headFilter} AND (a.building_name = ?) AND (a.maintenance_invoice_date BETWEEN ? AND ?){$expenseTypeFilter}
    ORDER BY acc_code_val, maintenance_invoice_no
  ";
  return DB::select($sql, array_merge([$buildingName, $date1, $date2], $params));
}

public function expenseDetailsReportPdfV2(Request $request){
  $user         = Auth::user()->username;
  $date1        = $request['start_date'];
  $date2        = $request['end_date'];
  $buildingId   = $request['building_name'] ?? '';
  $reportType   = $request['report_type'];
  $downloadType = $request['download_type'];
  $expenseType  = $request['expense_type'] ?? '';
  $glHead       = $expenseType === 'gl' ? (string) ($request['gl_head'] ?? '') : '';

  $buildingName = '';
  if (!empty($buildingId)) {
    $building = Building::find($buildingId);
    $buildingName = $building ? $building->building_name : '';
  }

  $rows = $this->expenseDetailsV2Query($date1, $date2, $buildingName, $expenseType, $glHead);

  // Group by accounting code, same as the Jasper templates' Group1 (groupExpression: acc_code_val)
  $grouped = [];
  // Nested by building, then by accounting code (Group1 in the Jasper templates).
  // When a single building is filtered, this collapses to one outer entry and
  // renders identically to before. When unfiltered ("All Buildings"), each
  // building gets its own banner so rows/subtotals are never ambiguous about
  // which building they belong to.
  foreach ($rows as $row) {
    $grouped[$row->building_name][$row->acc_code_val]['desc'] = $row->acc_code_desc;
    $grouped[$row->building_name][$row->acc_code_val]['rows'][] = $row;
  }
  ksort($grouped);
  foreach ($grouped as &$buildingGroups) {
    ksort($buildingGroups);
  }
  unset($buildingGroups);

  $showBuildingBanner = count($grouped) > 1;

  $data = [
    'grouped'            => $grouped,
    'showBuildingBanner' => $showBuildingBanner,
    'date1'       => $date1,
    'date2'       => $date2,
    'user'        => $user,
    'buildingName'=> $buildingName,
    'reportType'  => $reportType,
  ];

  if ($downloadType == 'pdf') {
    ini_set('memory_limit', '256M');
    set_time_limit(300);
    try {
      require_once base_path('vendor/setasign/fpdf/fpdf.php');

      $isSummary = $reportType == 1;
      $filename = ($isSummary ? 'expense_details_summary_v2_' : 'expense_details_v2_') . $date2 . '.pdf';

      $pdf = new \Modules\BackOffice\Pdf\ExpenseDetailsV2Pdf('P', 'mm', 'A3');
      $pdf->AliasNbPages();
      $pdf->SetAutoPageBreak(false);
      $pdf->SetMargins(10, 10, 10);

      $marginLeft  = 10;
      $marginRight = 10;
      $pageW       = 297;
      $usableW     = $pageW - $marginLeft - $marginRight; // 277
      $pageBreakY  = 405; // leave room for the footer

      $lineH = 4.2;

      $logoPath = public_path('img/logo_pdf.jpg');

      $drawHeader = function() use ($pdf, $marginLeft, $usableW, $date1, $date2, $buildingName, $user, $logoPath, $isSummary) {
        $pdf->AddPage();

        if (file_exists($logoPath)) {
          $pdf->Image($logoPath, $marginLeft, 8, 32);
        }

        $pdf->SetXY($marginLeft, 10);
        $pdf->SetFont('Arial', 'B', 18);
        $pdf->Cell($usableW, 10, 'Expense Details', 0, 1, 'C');

        $pdf->SetXY($marginLeft, 8);
        $pdf->SetFont('Arial', 'B', 8);
        $pdf->Cell($usableW - 40, 5, '', 0, 0);
        $pdf->Cell(20, 5, 'Report date :', 0, 0, 'L');
        $pdf->SetFont('Arial', '', 8);
        $pdf->Cell(20, 5, date('d/m/Y H:i'), 0, 1, 'L');

        $pdf->SetXY($marginLeft, 13);
        $pdf->SetFont('Arial', 'B', 8);
        $pdf->Cell($usableW - 40, 5, '', 0, 0);
        $pdf->Cell(20, 5, 'User ID :', 0, 0, 'L');
        $pdf->SetFont('Arial', '', 8);
        $pdf->Cell(20, 5, $user, 0, 1, 'L');

        $pdf->SetXY($marginLeft, 28);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(30, 6, 'Date From :', 0, 0, 'L');
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(0, 6, date('d/m/Y', strtotime($date1)), 0, 1, 'L');

        $pdf->SetX($marginLeft);
        $pdf->SetFont('Arial', 'B', 9);
        $pdf->Cell(30, 6, 'Date To :', 0, 0, 'L');
        $pdf->SetFont('Arial', '', 9);
        $pdf->Cell(0, 6, date('d/m/Y', strtotime($date2)), 0, 1, 'L');

        if ($buildingName !== '') {
          $pdf->SetX($marginLeft);
          $pdf->SetFont('Arial', 'B', 9);
          $pdf->Cell(30, 6, 'Building Name :', 0, 0, 'L');
          $pdf->SetFont('Arial', '', 9);
          $pdf->Cell(0, 6, $buildingName, 0, 1, 'L');
        }

        $pdf->Ln(2);
      };

      // word-wrap helper: returns wrapped lines that fit within $w at the pdf's current font
      $wrap = function($text, $w) use ($pdf) {
        $text = (string)$text;
        $words = preg_split('/\s+/', trim($text));
        $lines = [];
        $line = '';
        foreach ($words as $word) {
          $test = $line === '' ? $word : $line . ' ' . $word;
          if ($pdf->GetStringWidth($test) > $w - 2 && $line !== '') {
            $lines[] = $line;
            $line = $word;
          } else {
            $line = $test;
          }
        }
        if ($line !== '' || empty($lines)) $lines[] = $line;
        return $lines;
      };

      // draws a single bordered/filled cell whose text is vertically centered within a given row height
      $vCell = function($x, $y, $w, $rowH, $text, $align, $fill, $border = true) use ($pdf, $lineH) {
        if ($fill !== null) {
          $pdf->SetFillColor($fill[0], $fill[1], $fill[2]);
          $pdf->Rect($x, $y, $w, $rowH, 'F');
        }
        if ($border) {
          $pdf->Rect($x, $y, $w, $rowH);
        }
        $pdf->SetXY($x + 1, $y + ($rowH - $lineH) / 2);
        $pdf->Cell($w - 2, $lineH, $text, 0, 0, $align);
      };

      if ($isSummary) {
        $cols = ['Code' => 30, 'Description' => 202, 'Amount' => 45];

        $drawTableHeader = function() use ($pdf, $marginLeft, $cols, $lineH) {
          $pdf->SetFillColor(4, 93, 194);
          $pdf->SetTextColor(255, 255, 255);
          $pdf->SetFont('Arial', 'B', 9);
          $x = $marginLeft;
          $y = $pdf->GetY();
          foreach ($cols as $label => $w) {
            $pdf->Rect($x, $y, $w, 7, 'F');
            $pdf->SetXY($x + 1, $y + (7 - $lineH) / 2);
            $pdf->Cell($w - 2, $lineH, $label, 0, 0, $label == 'Amount' ? 'R' : 'L');
            $x += $w;
          }
          $pdf->SetXY($marginLeft, $y + 7);
          $pdf->SetTextColor(0, 0, 0);
        };

        $drawBuildingBanner = function($buildingLabel) use ($pdf, $marginLeft, $cols, $lineH) {
          $x = $marginLeft; $y = $pdf->GetY();
          $w = array_sum($cols);
          $pdf->SetFillColor(70, 70, 95);
          $pdf->Rect($x, $y, $w, 7, 'F');
          $pdf->SetTextColor(255, 255, 255);
          $pdf->SetFont('Arial', 'B', 10);
          $pdf->SetXY($x + 2, $y + (7 - $lineH) / 2);
          $pdf->Cell($w - 4, $lineH, 'Building : ' . $buildingLabel, 0, 0, 'L');
          $pdf->SetXY($marginLeft, $y + 7);
          $pdf->SetTextColor(0, 0, 0);
        };

        $drawHeader();
        $drawTableHeader();

        $grandTotal = 0;

        foreach ($grouped as $buildingLabel => $accGroups) {
          if ($showBuildingBanner) {
            if ($pdf->GetY() + 7 > $pageBreakY) {
              $drawHeader();
              $drawTableHeader();
            }
            $drawBuildingBanner($buildingLabel);
          }

          $buildingTotal = 0;
          $even = false;
          foreach ($accGroups as $accCode => $group) {
            $subTotal = 0;
            foreach ($group['rows'] as $row) {
              $subTotal += (float)$row->debit_amt;
            }
            $buildingTotal += $subTotal;

            if ($pdf->GetY() + 6 > $pageBreakY) {
              $drawHeader();
              $drawTableHeader();
            }

            $even = !$even;
            $fill = $even ? [220, 235, 245] : [255, 255, 255];
            $x = $marginLeft; $y = $pdf->GetY();
            $pdf->SetFont('Arial', '', 8);
            $vCell($x, $y, $cols['Code'], 6, $accCode, 'L', $fill); $x += $cols['Code'];
            $vCell($x, $y, $cols['Description'], 6, $group['desc'], 'L', $fill); $x += $cols['Description'];
            $vCell($x, $y, $cols['Amount'], 6, number_format($subTotal, 3), 'R', $fill);
            $pdf->SetXY($marginLeft, $y + 6);
          }

          $grandTotal += $buildingTotal;

          if ($showBuildingBanner) {
            if ($pdf->GetY() + 7 > $pageBreakY) {
              $drawHeader();
              $drawTableHeader();
            }
            $x = $marginLeft; $y = $pdf->GetY();
            $subW = $cols['Code'] + $cols['Description'];
            $pdf->SetFont('Arial', 'B', 8);
            $vCell($x, $y, $subW, 6, 'Building Total :', 'R', [232, 244, 252]);
            $vCell($x + $subW, $y, $cols['Amount'], 6, number_format($buildingTotal, 3), 'R', [232, 244, 252]);
            $pdf->SetXY($marginLeft, $y + 8);
          }
        }

        if ($pdf->GetY() + 8 > $pageBreakY) {
          $drawHeader();
        }
        $x = $marginLeft; $y = $pdf->GetY() + 2;
        $subW = $cols['Code'] + $cols['Description'];
        $pdf->SetFont('Arial', 'B', 9);
        $vCell($x, $y, $subW, 7, 'Total :', 'R', [222, 235, 250]);
        $vCell($x + $subW, $y, $cols['Amount'], 7, number_format($grandTotal, 3), 'R', [222, 235, 250]);
      } else {
        $cols = ['Sl' => 14, 'Invoice' => 36, 'Date' => 28, 'Description' => 105, 'RefNo' => 38, 'Type' => 26, 'Amount' => 30];

        $expenseTypeLabel = function($row) {
          if ($row->source === 'GL') return 'General Ledger';
          return $row->expense_type ?: '-';
        };

        $drawTableHeader = function() use ($pdf, $marginLeft, $cols, $lineH) {
          $pdf->SetFillColor(4, 93, 194);
          $pdf->SetTextColor(255, 255, 255);
          $pdf->SetFont('Arial', 'B', 8);
          $labels = ['Sl' => 'Sl No:', 'Invoice' => 'Invoice No:', 'Date' => 'Invoice Date', 'Description' => 'Description', 'RefNo' => 'Reference No', 'Type' => 'Type', 'Amount' => 'Amount'];
          $x = $marginLeft;
          $y = $pdf->GetY();
          foreach ($cols as $key => $w) {
            $pdf->Rect($x, $y, $w, 7, 'F');
            $pdf->SetXY($x + 1, $y + (7 - $lineH) / 2);
            $pdf->Cell($w - 2, $lineH, $labels[$key], 0, 0, $key == 'Amount' ? 'R' : 'L');
            $x += $w;
          }
          $pdf->SetXY($marginLeft, $y + 7);
          $pdf->SetTextColor(0, 0, 0);
        };

        $drawBuildingBanner = function($buildingLabel) use ($pdf, $marginLeft, $cols, $lineH) {
          $x = $marginLeft; $y = $pdf->GetY();
          $w = array_sum($cols);
          $pdf->SetFillColor(70, 70, 95);
          $pdf->Rect($x, $y, $w, 7, 'F');
          $pdf->SetTextColor(255, 255, 255);
          $pdf->SetFont('Arial', 'B', 10);
          $pdf->SetXY($x + 2, $y + (7 - $lineH) / 2);
          $pdf->Cell($w - 4, $lineH, 'Building : ' . $buildingLabel, 0, 0, 'L');
          $pdf->SetXY($marginLeft, $y + 7);
          $pdf->SetTextColor(0, 0, 0);
        };

        $drawHeader();
        $drawTableHeader();

        $grandTotal = 0;
        $sl = 0;

        foreach ($grouped as $buildingLabel => $accGroups) {
          if ($showBuildingBanner) {
            if ($pdf->GetY() + 6 > $pageBreakY) {
              $drawHeader();
              $drawTableHeader();
            }
            $drawBuildingBanner($buildingLabel);
          }

          $buildingTotal = 0;

          foreach ($accGroups as $accCode => $group) {
            if ($pdf->GetY() + 6 > $pageBreakY) {
              $drawHeader();
              $drawTableHeader();
            }

            // group header row: "Expense Type | <code> | <description>"
            $x = $marginLeft; $y = $pdf->GetY();
            $groupFill = [160, 201, 242];
            $pdf->SetFont('Arial', 'B', 8);
            $vCell($x, $y, $cols['Sl'], 6, '', 'L', $groupFill); $x += $cols['Sl'];
            $vCell($x, $y, $cols['Invoice'], 6, 'Expense Type', 'L', $groupFill); $x += $cols['Invoice'];
            $vCell($x, $y, $cols['Date'], 6, $accCode, 'L', $groupFill); $x += $cols['Date'];
            $vCell($x, $y, $cols['Description'], 6, $group['desc'], 'L', $groupFill); $x += $cols['Description'];
            $vCell($x, $y, $cols['RefNo'], 6, '', 'L', $groupFill); $x += $cols['RefNo'];
            $vCell($x, $y, $cols['Type'], 6, '', 'L', $groupFill); $x += $cols['Type'];
            $vCell($x, $y, $cols['Amount'], 6, '', 'R', $groupFill);
            $pdf->SetXY($marginLeft, $y + 6);

            $subTotal = 0;
            $even = false;

            foreach ($group['rows'] as $row) {
              $subTotal += (float)$row->debit_amt;
              $sl++;

              $pdf->SetFont('Arial', '', 7);
              $descLines = $wrap($row->maintenance_invoice_desc, $cols['Description']);
              $rowH = max(1, count($descLines)) * $lineH;

              if ($pdf->GetY() + $rowH > $pageBreakY) {
                $drawHeader();
                $drawTableHeader();
                $pdf->SetFont('Arial', '', 7);
              }

              $even = !$even;
              $fill = $even ? [220, 235, 245] : [255, 255, 255];
              $x = $marginLeft; $y = $pdf->GetY();

              $pdf->SetFillColor($fill[0], $fill[1], $fill[2]);
              $pdf->Rect($x, $y, array_sum($cols), $rowH, 'F');

              $pdf->Rect($x, $y, $cols['Sl'], $rowH);
              $pdf->SetXY($x + 1, $y + ($rowH - $lineH) / 2);
              $pdf->Cell($cols['Sl'] - 2, $lineH, $sl, 0, 0, 'L');
              $x += $cols['Sl'];

              $pdf->Rect($x, $y, $cols['Invoice'], $rowH);
              $pdf->SetXY($x + 1, $y + ($rowH - $lineH) / 2);
              $pdf->Cell($cols['Invoice'] - 2, $lineH, $row->maintenance_invoice_no, 0, 0, 'L');
              $x += $cols['Invoice'];

              $pdf->Rect($x, $y, $cols['Date'], $rowH);
              $pdf->SetXY($x + 1, $y + ($rowH - $lineH) / 2);
              $pdf->Cell($cols['Date'] - 2, $lineH, $row->maintenance_invoice_date ? date('d/m/Y', strtotime($row->maintenance_invoice_date)) : '', 0, 0, 'L');
              $x += $cols['Date'];

              $pdf->Rect($x, $y, $cols['Description'], $rowH);
              $ty = $y;
              foreach ($descLines as $dl) {
                $pdf->SetXY($x + 1, $ty);
                $pdf->Cell($cols['Description'] - 2, $lineH, $dl, 0, 0, 'L');
                $ty += $lineH;
              }
              $x += $cols['Description'];

              $pdf->Rect($x, $y, $cols['RefNo'], $rowH);
              $pdf->SetXY($x + 1, $y + ($rowH - $lineH) / 2);
              $pdf->Cell($cols['RefNo'] - 2, $lineH, $row->maintenance_invoice_refer_no, 0, 0, 'L');
              $x += $cols['RefNo'];

              $pdf->Rect($x, $y, $cols['Type'], $rowH);
              $pdf->SetXY($x + 1, $y + ($rowH - $lineH) / 2);
              $pdf->Cell($cols['Type'] - 2, $lineH, $expenseTypeLabel($row), 0, 0, 'L');
              $x += $cols['Type'];

              $pdf->Rect($x, $y, $cols['Amount'], $rowH);
              $pdf->SetXY($x + 1, $y + ($rowH - $lineH) / 2);
              $pdf->Cell($cols['Amount'] - 2, $lineH, number_format((float)$row->debit_amt, 3), 0, 0, 'R');

              $pdf->SetXY($marginLeft, $y + $rowH);
            }

            $buildingTotal += $subTotal;

            if ($pdf->GetY() + 7 > $pageBreakY) {
              $drawHeader();
              $drawTableHeader();
            }

            $x = $marginLeft; $y = $pdf->GetY();
            $subW = $cols['Sl'] + $cols['Invoice'] + $cols['Date'] + $cols['Description'] + $cols['RefNo'] + $cols['Type'];
            $pdf->SetFont('Arial', 'B', 8);
            $vCell($x, $y, $subW, 7, 'Total :', 'R', null, false);
            $vCell($x + $subW, $y, $cols['Amount'], 7, number_format($subTotal, 3), 'R', null, false);
            $pdf->SetXY($marginLeft, $y + 9);
          }

          $grandTotal += $buildingTotal;

          if ($showBuildingBanner) {
            if ($pdf->GetY() + 7 > $pageBreakY) {
              $drawHeader();
              $drawTableHeader();
            }
            $x = $marginLeft; $y = $pdf->GetY();
            $subW = $cols['Sl'] + $cols['Invoice'] + $cols['Date'] + $cols['Description'] + $cols['RefNo'] + $cols['Type'];
            $pdf->SetFont('Arial', 'B', 8);
            $vCell($x, $y, $subW, 7, 'Building Total :', 'R', [232, 244, 252]);
            $vCell($x + $subW, $y, $cols['Amount'], 7, number_format($buildingTotal, 3), 'R', [232, 244, 252]);
            $pdf->SetXY($marginLeft, $y + 9);
          }
        }

        if ($pdf->GetY() + 10 > $pageBreakY) {
          $drawHeader();
        }
        $x = $marginLeft; $y = $pdf->GetY();
        $subW = $cols['Sl'] + $cols['Invoice'] + $cols['Date'] + $cols['Description'] + $cols['RefNo'] + $cols['Type'];
        $pdf->SetFont('Arial', 'B', 9);
        $vCell($x, $y, $subW, 7, 'Total :', 'R', [222, 235, 250]);
        $vCell($x + $subW, $y, $cols['Amount'], 7, number_format($grandTotal, 3), 'R', [222, 235, 250]);
      }

      $content = $pdf->Output('S');
      return response($content, 200, [
        'Content-Type'        => 'application/pdf',
        'Content-Disposition' => 'attachment; filename="' . $filename . '"',
      ]);
    } catch (\Throwable $e) {
      return response('PDF Error: ' . $e->getMessage(), 500);
    }
  } else {
    $filename = ($reportType == 1 ? 'expense_details_summary_v2_' : 'expense_details_v2_') . $date2 . '.xlsx';
    return \Excel::download(
      new ExpenseDetailsV2Export($data),
      $filename
    );
  }
}

/**
 * Bundles one PDF per in-house service report (identified via
 * maintenance_invoice_details.service_report_id, same signal used by the
 * Expense Details v2 In-house filter) into a ZIP, grouped into a folder
 * per building.
 */
public function expenseDetailsServiceReportsZip(Request $request){
  $user       = Auth::user()->username;
  $date1      = $request['start_date'];
  $date2      = $request['end_date'];
  $buildingId = $request['building_name'] ?? '';

  $buildingName = '';
  if (!empty($buildingId)) {
    $building = Building::find($buildingId);
    $buildingName = $building ? $building->building_name : '';
  }

  $params = [$date1, $date2];
  $buildingFilter = '';
  if ($buildingName !== '') {
    $buildingFilter = ' AND b.building_name = ?';
    $params[] = $buildingName;
  }

  $serviceReportIds = DB::select("
    SELECT DISTINCT mid.service_report_id
    FROM maintenance_invoices mi
    INNER JOIN maintenance_invoice_details mid ON mid.maintenance_invoice_id = mi.id
    INNER JOIN buildings b ON b.id = mid.building_id
    WHERE mid.debit_amt <> '0' AND mi.deleted_at IS NULL
      AND mid.service_report_id IS NOT NULL
      AND mi.maintenance_invoice_date BETWEEN ? AND ?{$buildingFilter}
  ", $params);

  if (empty($serviceReportIds)) {
    return response('No in-house service reports found for the selected filters.', 404);
  }

  $logoPath = public_path('img/logo_pdf.jpg');
  $logo = file_exists($logoPath) ? 'data:image/jpeg;base64,' . base64_encode(file_get_contents($logoPath)) : null;

  $tempDir = storage_path('app/temp/service_reports_' . time());
  if (!file_exists($tempDir)) {
    mkdir($tempDir, 0755, true);
  }

  $files = [];

  foreach ($serviceReportIds as $ref) {
    $srId = $ref->service_report_id;

    $header = DB::selectOne("
      SELECT csr.id AS service_report_id, csr.service_report_no, csr.created_at AS report_date,
             b.building_name, u.unit_no, ce.complaint_no, cc.checklist_desc
      FROM complaint_service_report csr
      LEFT JOIN complaint_service_report_checklist csrc ON csrc.complaint_service_report_id = csr.id
      LEFT JOIN complaint_checklists cc ON cc.id = csrc.checklist_id
      LEFT JOIN complaint_enquiries ce ON ce.id = cc.complaint_enquiries_id
      LEFT JOIN buildings b ON b.id = ce.building_id
      LEFT JOIN units u ON u.id = ce.unit_id
      WHERE csr.id = ?
    ", [$srId]);

    if (!$header) {
      continue;
    }

    $items = DB::select("
      SELECT csri.quantity, csri.material_charge, csri.labour_charge, csri.total_charge,
             i.inventories_name
      FROM complaint_service_report_inv csri
      LEFT JOIN inventories i ON i.id = csri.inventory_id
      WHERE csri.complaint_service_report_id = ?
    ", [$srId]);

    $reportBuildingName = $header->building_name ?: 'Unassigned';

    $data = [
      'header' => $header,
      'items'  => $items,
      'user'   => $user,
      'logo'   => $logo,
    ];

    $pdf = \PDF::loadView('backoffice::Reports.service_report_pdf', $data)->setPaper('a4', 'portrait');

    $safeBuilding = preg_replace('/[^A-Za-z0-9_\-]/', '_', $reportBuildingName);
    $safeReportNo = preg_replace('/[^A-Za-z0-9_\-]/', '_', $header->service_report_no ?: ('SR' . $srId));
    $fileName = $safeReportNo . '.pdf';
    $filePath = $tempDir . '/' . $safeBuilding . '_' . $fileName;
    $pdf->save($filePath);

    $files[] = ['path' => $filePath, 'zipEntry' => $reportBuildingName . '/' . $fileName];
  }

  if (empty($files)) {
    return response('No in-house service reports found for the selected filters.', 404);
  }

  $zipFileName = 'Service_Reports_' . $date2 . '.zip';
  $zipPath = $tempDir . '/' . $zipFileName;
  $zip = new ZipArchive();
  if ($zip->open($zipPath, ZipArchive::CREATE) === true) {
    foreach ($files as $file) {
      $zip->addFile($file['path'], $file['zipEntry']);
    }
    $zip->close();
  }

  foreach ($files as $file) {
    if (file_exists($file['path'])) {
      unlink($file['path']);
    }
  }

  return response()->download($zipPath, $zipFileName)->deleteFileAfterSend(true);
}

/*
 *
 * Expense Details v2 ends
 *
 */

/*
 *
 * Monthly Tenancy Details starts
 *
 */

public function showMonthlyTenancyReport(){
  $locations = Location::active()->get();
  $managementTypes = ManagementType::active()->get();
  return view('backoffice::Reports.monthly_tenancy_report',compact('locations','managementTypes'));
}

public function monthlyTenancyReportPdf(Request $request){
  $user = Auth::user()->username;
  $as_on_date = $request['as_on_date'];
  $location_id = !empty($request['location_id']) ? $request['location_id'] : '0';
  $management_id = !empty($request['management_id']) ? $request['management_id'] : '0';

  $rows = DB::select("
      SELECT b.building_name, l.locations_name, m.management_types_name,
             COUNT(u.id) AS total_units,
             SUM(CASE WHEN u.unit_vaccant_status != 0 THEN 1 ELSE 0 END) AS occupied,
             SUM(CASE WHEN u.unit_vaccant_status = 0 THEN 1 ELSE 0 END) AS vacant,
             CASE WHEN COUNT(u.id) > 0 THEN
               ROUND((SUM(CASE WHEN u.unit_vaccant_status != 0 THEN 1 ELSE 0 END)::numeric / COUNT(u.id)::numeric) * 100, 2)
             ELSE 0 END AS occupancy_pct
      FROM buildings b
      JOIN locations l ON b.location_id = l.id
      JOIN management_types m ON b.management_id = m.id
      JOIN units u ON u.building_id = b.id AND u.unit_status = 1
      WHERE b.building_status = 1
        AND (? = '0' OR b.location_id = CAST(? AS INTEGER))
        AND (? = '0' OR b.management_id = CAST(? AS INTEGER))
      GROUP BY b.building_name, l.locations_name, m.management_types_name
      ORDER BY l.locations_name, b.building_name
  ", [$location_id, $location_id, $management_id, $management_id]);

  $totalUnits    = collect($rows)->sum('total_units');
  $totalOccupied = collect($rows)->sum('occupied');
  $totalVacant   = collect($rows)->sum('vacant');
  $totalOccupancyPct = $totalUnits > 0 ? round(($totalOccupied / $totalUnits) * 100, 2) : 0;

  $groupedRows = collect($rows)->groupBy('locations_name')->map(function ($locationRows, $locationName) {
      $locUnits    = $locationRows->sum('total_units');
      $locOccupied = $locationRows->sum('occupied');
      $locVacant   = $locationRows->sum('vacant');
      $locOccPct   = $locUnits > 0 ? round(($locOccupied / $locUnits) * 100, 2) : 0;
      return [
          'rows'          => $locationRows,
          'totalUnits'    => $locUnits,
          'totalOccupied' => $locOccupied,
          'totalVacant'   => $locVacant,
          'occupancyPct'  => $locOccPct,
      ];
  });

  $data = compact('groupedRows', 'user', 'as_on_date', 'totalUnits', 'totalOccupied', 'totalVacant', 'totalOccupancyPct');

  if(isset($request->download_type)){

    if($request->download_type == 'pdf'){
      $logoPath = public_path('img/logo_pdf.jpg');
      $data['logo'] = 'data:image/jpeg;base64,' . base64_encode(file_get_contents($logoPath));
      $pdf = \PDF::loadView('backoffice::Reports.monthly_tenancy_report_pdf', $data)
                  ->setPaper('a4', 'landscape');
      return $pdf->download('monthly_tenancy_report.pdf');
    }else{
      return \Excel::download(new MonthlyTenancyReportExport($data), 'monthly_tenancy_report.xlsx');
    }
  }
}

/*
 *
 * Monthly Tenancy Details ends
 *
 */

/*
 *
 * MERA Rent Receipt Report starts
 *
 */

/**
 * Receipt types offered by the MERA Rent Receipt Report filter, keyed by the
 * receipts_generation_type stored on the receipt.
 * 0 tenant/rent, 1 general, 2 deposit - see RentReceiptGenerationController.
 */
const MERA_RECEIPT_TYPES = [
    '0' => 'Rent',
    '2' => 'Deposit',
    '1' => 'General',
];

public function showMeraRentReceiptReport(){
    $buildings = Building::active()->where('building_name', 'ILIKE', '%-MERA')->orderBy('building_name','asc')->get();
    $receiptTypes = self::MERA_RECEIPT_TYPES;
    return view('backoffice::Reports.mera_rent_receipt_report', compact('buildings','receiptTypes'));
}

public function meraRentReceiptReportDownload(Request $request){
    $user = Auth::user()->username;
    $reportMonth = Carbon::createFromFormat('Y-m', $request->report_month);
    $startDate = $reportMonth->copy()->startOfMonth()->format('Y-m-d');
    $endDate = $reportMonth->copy()->endOfMonth()->format('Y-m-d');
    $period = $reportMonth->format('F Y');
    $buildingIds = $request->building_ids;
    $downloadType = $request->download_type;

    // Receipt Type filter. Whitelisted rather than trusted: the value goes
    // straight into the WHERE, and an unexpected one would silently widen the
    // report. Anything not recognised falls back to Rent, which is the default
    // in the dropdown and the behaviour this report had before the filter.
    $receiptType = (string) $request->input('receipt_type', '0');
    if (!array_key_exists($receiptType, self::MERA_RECEIPT_TYPES)) {
        $receiptType = '0';
    }
    $receiptTypeLabel = self::MERA_RECEIPT_TYPES[$receiptType];

    $logoPath = public_path('img/logo_pdf.jpg');
    $logoBase64 = 'data:image/jpeg;base64,' . base64_encode(file_get_contents($logoPath));

    $files = [];
    $tempDir = storage_path('app/temp/mera_rent_receipt_' . time());
    if (!file_exists($tempDir)) {
        mkdir($tempDir, 0755, true);
    }

    foreach ($buildingIds as $buildingId) {
        $rows = DB::select("
            SELECT b.building_name, rg.receipts_generation_receipt_no AS doc_no,
                   rg.receipts_generation_receipt_date AS doc_date,
                   u.unit_no, tc.tenant_contract_rent AS rent,
                   t.tenant_code, t.tenant_name,
                   CASE WHEN rg.receipts_generation_payment_method = 1 THEN 'Cheque'
                        WHEN rg.receipts_generation_payment_method = 3 THEN 'Bank Transfer'
                        ELSE 'Cash' END AS payment_method,
                   rg.receipts_generation_cheque_no AS cheque_no,
                   rg.receipts_generation_eff_from AS eff_from,
                   rg.receipts_generation_eff_to AS eff_to,
                   rg.receipts_generation_amt AS amount,
                   ut.unit_types_name AS unit_type
            FROM receipts_generation rg
            LEFT JOIN tenant_contracts tc ON rg.tenant_contract_id = tc.id
            LEFT JOIN tenant t ON tc.tenant_id = t.id
            LEFT JOIN units u ON tc.unit_id = u.id
            LEFT JOIN unit_types ut ON ut.id = u.unit_type_id
            LEFT JOIN buildings b ON u.building_id = b.id
            WHERE rg.receipts_generation_status <> 2
              AND rg.receipts_generation_receipt_date BETWEEN ? AND ?
              AND rg.receipts_generation_type = ?
              AND rg.deleted_at IS NULL
              AND b.id = ?
            ORDER BY u.unit_no
        ", [$startDate, $endDate, $receiptType, $buildingId]);

        $buildingName = count($rows) > 0 ? $rows[0]->building_name : Building::find($buildingId)->building_name;
        $safeName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $buildingName);
        $monthName = $reportMonth->format('F');
        $year = $reportMonth->format('Y');

        $data = [
            'rows' => $rows,
            'buildingName' => $buildingName,
            'period' => $period,
            'user' => $user,
            'logo' => $logoBase64,
            'receiptTypeLabel' => $receiptTypeLabel,
        ];

        // Rent keeps the original file name so existing filing is undisturbed;
        // the other two are tagged so the files are not mistaken for rent.
        $typeSuffix = $receiptType === '0' ? '' : '_' . $receiptTypeLabel;

        if ($downloadType == 'pdf') {
            $fileName = $safeName . $typeSuffix . '_' . $monthName . '_' . $year . '.pdf';
            $pdf = \PDF::loadView('backoffice::Reports.mera_rent_receipt_pdf', $data)
                        ->setPaper('a4', 'landscape');
            $filePath = $tempDir . '/' . $fileName;
            $pdf->save($filePath);
        } else {
            $fileName = $safeName . $typeSuffix . '_' . $monthName . '_' . $year . '.xlsx';
            $filePath = $tempDir . '/' . $fileName;
            $content = \Excel::raw(new MeraRentReceiptReportExport($data), \Maatwebsite\Excel\Excel::XLSX);
            file_put_contents($filePath, $content);
        }

        $files[] = ['path' => $filePath, 'name' => $fileName];
    }

    // If only 1 building, return file directly
    if (count($files) === 1) {
        $file = $files[0];
        return response()->download($file['path'], $file['name'])->deleteFileAfterSend(true);
    }

    // Multiple buildings: create ZIP
    $zipFileName = 'MERA_' . $receiptTypeLabel . '_Receipt_' . $reportMonth->format('F_Y') . '.zip';
    $zipPath = $tempDir . '/' . $zipFileName;
    $zip = new ZipArchive();
    if ($zip->open($zipPath, ZipArchive::CREATE) === true) {
        foreach ($files as $file) {
            $zip->addFile($file['path'], $file['name']);
        }
        $zip->close();
    }

    // Cleanup individual files after zipping
    foreach ($files as $file) {
        if (file_exists($file['path'])) {
            unlink($file['path']);
        }
    }

    return response()->download($zipPath, $zipFileName)->deleteFileAfterSend(true);
}

/*
 *
 * MERA Rent Receipt Report ends
 *
 */

/*
 * Leasing Consultant Performance Dashboard
 */

public function showLeasingConsultantPerformance()
{
    return view('backoffice::Reports.leasing_consultant_performance');
}

public function leasingConsultantPerformanceData(Request $request)
{
    $period = $request->get('period', 'YTD');
    $year = $request->get('year', date('Y'));

    // Determine date range
    switch ($period) {
        case 'Q1':
            $startDate = "$year-01-01";
            $endDate = "$year-03-31";
            break;
        case 'Q2':
            $startDate = "$year-04-01";
            $endDate = "$year-06-30";
            break;
        case 'Q3':
            $startDate = "$year-07-01";
            $endDate = "$year-09-30";
            break;
        case 'Q4':
            $startDate = "$year-10-01";
            $endDate = "$year-12-31";
            break;
        case 'Custom':
            $startDate = $request->get('start_date', "$year-01-01");
            $endDate = $request->get('end_date', date('Y-m-d'));
            break;
        default: // YTD
            $startDate = "$year-01-01";
            $endDate = ($year == date('Y')) ? date('Y-m-d') : "$year-12-31";
            break;
    }

    $periodLabel = $period === 'Custom'
        ? Carbon::parse($startDate)->format('d M Y') . ' - ' . Carbon::parse($endDate)->format('d M Y')
        : $period . ' ' . $year . ' (' . Carbon::parse($startDate)->format('d M') . ' - ' . Carbon::parse($endDate)->format('d M Y') . ')';

    // Base query - using view_tenant_stage with DISTINCT id (matching Jasper report)
    $contracts = DB::select("
        SELECT DISTINCT ON (vt.id)
            vt.id,
            vt.employee_name,
            vt.building_name,
            vt.tenant_contract_rent,
            vt.tenant_contract_start_date
        FROM view_tenant_stage vt
        WHERE vt.work_flow_processes_code = '108'
          AND vt.sale_work_flow_processes_code = '108'
          AND vt.sales_enquiry_direct_contract = '1'
          AND vt.status = '1'
          AND vt.tenant_contract_start_date BETWEEN ? AND ?
    ", [$startDate, $endDate]);
    $contracts = collect($contracts);

    // KPIs
    $totalUnits = $contracts->count();
    $totalRent = $contracts->sum('tenant_contract_rent');
    $avgRent = $totalUnits > 0 ? round($totalRent / $totalUnits) : 0;

    $byEmployee = $contracts->groupBy('employee_name');
    $employeeUnits = $byEmployee->map(function ($group, $name) {
        $count = $group->count();
        $total = round($group->sum('tenant_contract_rent'), 3);
        return ['name' => $name, 'count' => $count, 'total' => $total, 'avg' => $count > 0 ? round($total / $count) : 0];
    })->values();

    $topByUnits = $employeeUnits->sortByDesc('count')->first();
    $topByAmount = $employeeUnits->sortByDesc('total')->first();

    // Leaderboard - top 5 by units
    $leaderboard = $employeeUnits->sortByDesc('count')->take(5)->values();

    // Rent by employee (all)
    $rentByEmployee = $employeeUnits->sortByDesc('total')->values();

    // Rent distribution buckets
    $buckets = [
        ['bucket' => '≤100', 'min' => 0, 'max' => 100],
        ['bucket' => '101-150', 'min' => 101, 'max' => 150],
        ['bucket' => '151-200', 'min' => 151, 'max' => 200],
        ['bucket' => '201-300', 'min' => 201, 'max' => 300],
        ['bucket' => '301+', 'min' => 301, 'max' => PHP_INT_MAX],
    ];
    $rentDistribution = collect($buckets)->map(function ($b) use ($contracts) {
        return [
            'bucket' => $b['bucket'],
            'count' => $contracts->filter(function ($c) use ($b) {
                return $c->tenant_contract_rent >= $b['min'] && $c->tenant_contract_rent <= $b['max'];
            })->count(),
        ];
    });

    // Top buildings by units
    $topBuildings = $contracts->groupBy('building_name')
        ->map(function ($group, $name) {
            return ['name' => $name, 'count' => $group->count()];
        })
        ->sortByDesc('count')
        ->take(5)
        ->values();

    return response()->json([
        'kpi' => [
            'totalUnits' => $totalUnits,
            'totalRent' => round($totalRent, 3),
            'avgRent' => $avgRent,
            'topByUnitsName' => $topByUnits ? $topByUnits['name'] : null,
            'topByUnitsCount' => $topByUnits ? $topByUnits['count'] : null,
            'topByAmountName' => $topByAmount ? $topByAmount['name'] : null,
            'topByAmountValue' => $topByAmount ? round($topByAmount['total'], 3) : null,
        ],
        'leaderboard' => $leaderboard,
        'rentByEmployee' => $rentByEmployee,
        'rentDistribution' => $rentDistribution,
        'topBuildings' => $topBuildings,
        'employeeSummary' => $employeeUnits->sortByDesc('count')->values(),
        'dateRange' => $periodLabel,
    ]);
}

/*
 *
 * Normal Management Report v2
 *
 */

// ── Allowed buildings for Normal Management Report v2 (filtered by ID) ────
private static $nmrV2BuildingIds = [
    430,  // 1323-Al Falaj
    217,  // Aashirwad Bldg
    320,  // Abdul Malik-Garage Plot
    319,  // Abdul Malik-Ruwi Bldg
    321,  // Abdul Malik-Rex Villas
    466,  // Adil Taqi-3 Flats
    67,   // Al Aroos
    470,  // Al Azain Bldg
    434,  // Al Hail-01 Bldg
    437,  // Al Hail-02 Bldg
    439,  // Al Hail-03 Bldg
    116,  // Al Khuwair House
    83,   // Al Manara Bldg
    303,  // Al Mir Bldg
    293,  // Al Munther Bldg
    108,  // Al Noor Bldg
    465,  // Al Qandeel-2 Bldg
    198,  // Al Rawahi Bldg
    427,  // Al Sahwa Square
    115,  // Al Suleyf Bldg
    435,  // Al Zahra Building
    18,   // Ali Bldg
    440,  // Ali-02 Bldg
    442,  // Ali-03 Bldg
    438,  // Anood Villas
    467,  // Avenue-6 Bldg
    323,  // Bait Abdullah
    243,  // Bait Fatma
    316,  // Bait Naseeb
    201,  // Bait Rafey
    288,  // Bait Rawan
    464,  // Bank Dhofar-Ansab
    461,  // Bank Dhofar-Darsait
    463,  // Bank Dhofar-Walja
    462,  // Bank Dhofar-Wearhouse
    423,  // Baraq Al Reef
    468,  // Bustan-171 Bldg
    66,   // Butterfly Bldg
    426,  // Dar Al Zain Complex
    54,   // Darsait Villas
    88,   // Dr.Nasser Bldg
    294,  // Ewan-M1 Bldg
    295,  // Falaj New Bldg
    299,  // GDS Bldg
    306,  // GETCO Towers
    469,  // Ghala-109 Bldg
    89,   // Habib House
    220,  // Haitham Jaffer Bldg
    322,  // Iman House
    26,   // KHA-1
    53,   // Karama Bldg
    413,  // Mahmood Bldg
    448,  // Mehdi Bldg
    424,  // Oman S1
    425,  // Oman S2
    206,  // RCA-120 Bldg
    105,  // Radhiya Bldg
    107,  // SS Ppty-Wadi Kabir
    402,  // Saif Wahaibi-Darsait Res.
    403,  // Saif Wahaibi-Darsait Shops
    404,  // Saif Wahaibi-Muttrah Bldg
    405,  // Saif Wahaibi-Qurum Villas
    187,  // Sama Bldg
    209,  // Samer Bldg (Samar Bldg)
    318,  // SMC Mabella Bldg
    208,  // Stella Bldg
    133,  // Takaful-2 Bldg
    429,  // Al Themar Bldg (Al Thamer Building)
    114,  // Mazoon Bldg (Mazoun Bldg)
    245,  // Narjis Bldg (Nargis Bldg)
    90,   // QCC (QSC)
    113,  // Trust Bldg
    // ── New AL- series buildings ──────────────────────────────
    474,  // AL-123-Amerat
    477,  // AL-1431-Mumtaz
    471,  // AL-192-Muttrah
    478,  // AL-2119-Ghubra
    472,  // AL-2162-Al Khuwair
    475,  // AL-249-Ghubra
    479,  // AL-3101-H.Road
    476,  // AL-352-Azaiba Villas
    481,  // AL-3744-Ruwi
    473,  // AL-37-Ruwi (requested as AL-37-Rex Road — verify name)
    480,  // AL-57-Walja
];

public function showNormalManagementReportV2()
{
    $buildings = Building::whereIn('id', self::$nmrV2BuildingIds)
        ->active()->orderBy('building_name', 'asc')->get();
    return view('backoffice::Reports.normal_management_report_v2', compact('buildings'));
}

public function normalManagementReportV2Generate(Request $request)
{
    ini_set('memory_limit', '512M');
    set_time_limit(600);

    $user        = Auth::user()->username;
    $buildingId  = $request->input('building_id', 'all');
    $month       = $request->input('month', 'all');
    $year        = (int)$request->input('year', date('Y'));

    // Determine which buildings to process
    if ($buildingId === 'all') {
        $buildings = Building::whereIn('id', self::$nmrV2BuildingIds)
            ->active()->orderBy('building_name', 'asc')->get();
    } else {
        $buildings = Building::where('id', $buildingId)->get();
    }

    // Determine which months to populate.
    // For the current year, only populate up to the last completed month.
    if ($month === 'all') {
        $currentYear  = (int)date('Y');
        $currentMonth = (int)date('n');
        if ($year === $currentYear) {
            $lastMonth = $currentMonth - 1;
            $monthsToPopulate = $lastMonth >= 1 ? range(1, $lastMonth) : [];
        } else {
            $monthsToPopulate = range(1, 12);
        }
    } else {
        $monthsToPopulate = [(int)$month];
    }

    $tempDir = storage_path('app/temp/normal_mgmt_' . time());
    if (!file_exists($tempDir)) {
        mkdir($tempDir, 0755, true);
    }

    $files = [];

    foreach ($buildings as $building) {
        $monthData = [];

        // ── Static per-building counts (queried once, not repeated each month) ──
        $totalUnits = DB::table('units')
            ->where('building_id', $building->id)
            ->where('unit_status', 1)
            ->count();

        $totalResidentialUnits = DB::table('units as u')
            ->join('unit_types as ut', 'ut.id', '=', 'u.unit_type_id')
            ->where('u.building_id', $building->id)
            ->where('u.unit_status', 1)
            ->whereRaw("(ut.unit_types_name ILIKE '%residential%' OR ut.unit_types_name ILIKE '%apart%' OR ut.unit_types_name ILIKE '%flat%' OR ut.unit_types_name ILIKE '%villa%' OR ut.unit_types_name ILIKE '%BR%' OR ut.unit_types_name ILIKE '%studio%' OR ut.unit_types_name = 'PH')")
            ->count();

        $totalCommercialUnits = DB::table('units as u')
            ->join('unit_types as ut', 'ut.id', '=', 'u.unit_type_id')
            ->where('u.building_id', $building->id)
            ->where('u.unit_status', 1)
            ->whereRaw("(ut.unit_types_name ILIKE '%commercial%' OR ut.unit_types_name ILIKE '%shop%' OR ut.unit_types_name ILIKE '%office%' OR ut.unit_types_name ILIKE '%showroom%' OR ut.unit_types_name ILIKE '%warehouse%')")
            ->count();

        // ── Batch expense data for the entire year (one query per building) ────
        $expenseRows = DB::select("
            SELECT month, expense_name, inhouse, acc_code, before_cutover, old_amc_vendor, SUM(expense_amount) AS expense_amount
            FROM (
                SELECT
                    EXTRACT(MONTH FROM mi.maintenance_invoice_date)::int AS month,
                    eh.expense_name,
                    (mid.service_report_id IS NOT NULL) AS inhouse,
                    ac.acc_code_val AS acc_code,
                    (mi.maintenance_invoice_date < '" . NormalManagementConsolidateSheet::AMC_CODES_FROM . "') AS before_cutover,
                    (mi.vendor_id IN (" . NormalManagementConsolidateSheet::oldAmcVendorList() . ")) AS old_amc_vendor,
                    CAST(mid.debit_amt AS NUMERIC) AS expense_amount
                FROM maintenance_invoice_details mid
                JOIN maintenance_invoices mi ON mi.id = mid.maintenance_invoice_id
                JOIN acc_codes ac ON ac.id = mid.ac_codes_id
                JOIN expense_head eh ON eh.acc_codes_id = ac.id
                WHERE mid.building_id = ?
                  AND EXTRACT(YEAR FROM mi.maintenance_invoice_date) = ?
                  AND mi.maintenance_invoice_status != 2
                  AND mi.deleted_at IS NULL
                UNION ALL
                SELECT
                    EXTRACT(MONTH FROM gl.doc_date)::int AS month,
                    eh.expense_name,
                    FALSE AS inhouse,
                    ac.acc_code_val AS acc_code,
                    (gl.doc_date < '" . NormalManagementConsolidateSheet::AMC_CODES_FROM . "') AS before_cutover,
                    FALSE AS old_amc_vendor,
                    CAST(gld.debit_amt AS NUMERIC) AS expense_amount
                FROM general_ledger_dim gld
                JOIN general_ledgers gl ON gl.id = gld.general_ledger_id
                JOIN acc_codes ac ON ac.id = gld.account_id
                JOIN expense_head eh ON eh.acc_codes_id = ac.id
                WHERE gld.building_id = ?
                  AND EXTRACT(YEAR FROM gl.doc_date) = ?
                  AND gl.general_ledger_status != 2
                  AND gl.deleted_at IS NULL
            ) src
            GROUP BY month, expense_name, inhouse, acc_code, before_cutover, old_amc_vendor
            ORDER BY month, expense_name
        ", [$building->id, $year, $building->id, $year]);

        $expensesByMonth = [];
        foreach ($expenseRows as $eRow) {
            $em = (int)$eRow->month;
            if (!isset($expensesByMonth[$em])) $expensesByMonth[$em] = [];
            $expensesByMonth[$em][] = $eRow;
        }

        // ── Batch occupancy counts for all months (two queries per building) ──
        $yearStart = $year . '-01-01';
        $yearEnd   = $year . '-12-01';

        $occupiedRows = DB::select("
            SELECT
                EXTRACT(MONTH FROM (gs.m + interval '1 month - 1 day'))::int AS month,
                COUNT(DISTINCT CASE WHEN ut.unit_types_name ILIKE '%residential%' OR ut.unit_types_name ILIKE '%apart%'
                       OR ut.unit_types_name ILIKE '%flat%' OR ut.unit_types_name ILIKE '%villa%'
                       OR ut.unit_types_name ILIKE '%BR%' OR ut.unit_types_name ILIKE '%studio%'
                       OR ut.unit_types_name = 'PH' THEN u.id END
                ) AS occupied_residential,
                COUNT(DISTINCT CASE WHEN ut.unit_types_name ILIKE '%commercial%' OR ut.unit_types_name ILIKE '%shop%'
                       OR ut.unit_types_name ILIKE '%office%' OR ut.unit_types_name ILIKE '%showroom%'
                       OR ut.unit_types_name ILIKE '%warehouse%' THEN u.id END
                ) AS occupied_commercial
            FROM generate_series(?::date, ?::date, '1 month') AS gs(m)
            LEFT JOIN tenant_contracts tc ON tc.tenant_contract_status != 2
                AND tc.tenant_contract_start_date <= (gs.m + interval '1 month - 1 day')::date
                AND (tc.tenant_contract_valid_to_date >= (gs.m + interval '1 month - 1 day')::date
                     OR tc.tenant_contract_valid_to_date IS NULL)
            LEFT JOIN units u ON u.id = tc.unit_id AND u.building_id = ? AND u.unit_status = 1
            LEFT JOIN unit_types ut ON ut.id = u.unit_type_id AND u.id IS NOT NULL
            GROUP BY gs.m
            ORDER BY gs.m
        ", [$yearStart, $yearEnd, $building->id]);

        $occupiedByMonth = [];
        foreach ($occupiedRows as $oRow) {
            $occupiedByMonth[(int)$oRow->month] = [
                'occupied_residential' => (int)$oRow->occupied_residential,
                'occupied_commercial'  => (int)$oRow->occupied_commercial,
            ];
        }

        $newLeasedRows = DB::select("
            SELECT
                EXTRACT(MONTH FROM tc.tenant_contract_start_date)::int AS month,
                COUNT(DISTINCT CASE WHEN ut.unit_types_name ILIKE '%residential%' OR ut.unit_types_name ILIKE '%apart%'
                       OR ut.unit_types_name ILIKE '%flat%' OR ut.unit_types_name ILIKE '%villa%'
                       OR ut.unit_types_name ILIKE '%BR%' OR ut.unit_types_name ILIKE '%studio%'
                       OR ut.unit_types_name = 'PH' THEN u.id END
                ) AS new_leased_residential,
                COUNT(DISTINCT CASE WHEN ut.unit_types_name ILIKE '%commercial%' OR ut.unit_types_name ILIKE '%shop%'
                       OR ut.unit_types_name ILIKE '%office%' OR ut.unit_types_name ILIKE '%showroom%'
                       OR ut.unit_types_name ILIKE '%warehouse%' THEN u.id END
                ) AS new_leased_commercial
            FROM tenant_contracts tc
            JOIN units u ON u.id = tc.unit_id AND u.building_id = ? AND u.unit_status = 1
            JOIN unit_types ut ON ut.id = u.unit_type_id
            WHERE tc.tenant_contract_status != 2
              AND EXTRACT(YEAR FROM tc.tenant_contract_start_date) = ?
            GROUP BY month
            ORDER BY month
        ", [$building->id, $year]);

        $newLeasedByMonth = [];
        foreach ($newLeasedRows as $nlRow) {
            $newLeasedByMonth[(int)$nlRow->month] = [
                'new_leased_residential' => (int)$nlRow->new_leased_residential,
                'new_leased_commercial'  => (int)$nlRow->new_leased_commercial,
            ];
        }

        // ── Legal contract ID lookup (contract-level, not unit-level) ────────────
        // Primary: legal.tenant_contract_id when the building has entries in the legal table.
        // Fallback: tenant name patterns for buildings with no legal table entries.
        // This ensures only the SPECIFIC contract flagged as legal is marked red,
        // not a later active renewal contract for the same tenant.
        $hasLegalTableEntries = DB::table('legal as l')
            ->join('units as u', 'u.id', '=', 'l.unit_id')
            ->where('u.building_id', $building->id)
            // a case open at some time in the report year (legal_is_closed = 2 means "lawyer accepted", not closed)
            ->where('l.created_at', '<=', $year . '-12-31 23:59:59')
            ->where(function ($q) use ($year) { $q->whereNull('l.closed_at')->orWhere('l.closed_at', '>=', $year . '-01-01'); })
            ->whereNotNull('l.tenant_contract_id')
            ->exists();

        if ($hasLegalTableEntries) {
            $legalRows = DB::select("
                SELECT DISTINCT l.tenant_contract_id
                FROM legal l
                JOIN units u ON u.id = l.unit_id
                WHERE u.building_id = ? AND l.created_at <= ? AND (l.closed_at IS NULL OR l.closed_at >= ?)
                  AND l.tenant_contract_id IS NOT NULL
            ", [$building->id, $year . '-12-31 23:59:59', $year . '-01-01']);
        } else {
            $legalRows = DB::select("
                SELECT DISTINCT tc.id AS tenant_contract_id
                FROM tenant_contracts tc
                JOIN tenant t ON t.id = tc.tenant_id
                JOIN units u ON u.id = tc.unit_id
                WHERE u.building_id = ? AND u.unit_status = 1
                  AND (t.tenant_name ILIKE '%-legal%' OR t.tenant_name ILIKE '%-U.legal%')
            ", [$building->id]);
        }
        $legalContractIds = [];
        foreach ($legalRows as $lr) {
            $legalContractIds[$lr->tenant_contract_id] = true;
        }

        // ── Per-month loop ────────────────────────────────────────────────────
        $landlordContractRows = $this->nmrLandlordContracts($building->id);

        foreach (range(1, 12) as $m) {
            $startDate = date('Y-m-d', mktime(0, 0, 0, $m, 1, $year));
            $endDate   = date('Y-m-t', mktime(0, 0, 0, $m, 1, $year));

            if (in_array($m, $monthsToPopulate)) {
                // ── Active unit data (CTE-based — no correlated subqueries per row) ──
                $units = DB::select("
                    WITH building_units AS (
                        SELECT u.id, u.unit_no, ut.unit_types_name AS unit_type
                        FROM units u
                        LEFT JOIN unit_types ut ON ut.id = u.unit_type_id
                        WHERE u.building_id = ? AND u.unit_status = 1
                    ),
                    active_contracts AS (
                        SELECT DISTINCT ON (tc.unit_id)
                            tc.id, tc.unit_id, tc.tenant_id, tc.tenant_contract_rent,
                            tc.tenant_contract_start_date, tc.tenant_contract_valid_to_date,
                            td.termination_date AS contract_termination_date
                        FROM tenant_contracts tc
                        JOIN building_units bu ON bu.id = tc.unit_id
                        LEFT JOIN (
                            SELECT contract_id, MAX(termination_date) AS termination_date
                            FROM termination
                            WHERE termination_date IS NOT NULL
                            GROUP BY contract_id
                        ) td ON td.contract_id = tc.id
                        WHERE tc.tenant_contract_start_date <= ?::date
                          AND (
                              (tc.tenant_contract_status = 1
                               AND (tc.tenant_contract_valid_to_date >= ?::date OR tc.tenant_contract_valid_to_date IS NULL))
                              OR
                              (tc.tenant_contract_status = 0
                               AND COALESCE(td.termination_date, tc.tenant_contract_valid_to_date) >= ?::date)
                          )
                        ORDER BY tc.unit_id, tc.tenant_contract_status DESC, tc.tenant_contract_start_date DESC
                    ),
                    all_receipts AS (
                        SELECT
                            tc_r.unit_id,
                            tc_r.tenant_id,
                            rg.receipts_generation_eff_from,
                            rg.receipts_generation_eff_to,
                            rg.receipts_generation_receipt_date,
                            rg.receipts_generation_amt, rg.receipts_generation_paid_to_landlord
                        FROM receipts_generation rg
                        JOIN tenant_contracts tc_r ON tc_r.id = rg.tenant_contract_id
                        JOIN building_units bu ON bu.id = tc_r.unit_id
                        WHERE rg.receipts_generation_status != 2
                          AND rg.deleted_at IS NULL
                          AND rg.receipts_generation_receipt_date::date <= ?::date
                    ),
                    rent_recd AS (
                        SELECT DISTINCT ON (unit_id, tenant_id)
                            unit_id, tenant_id, receipts_generation_eff_to AS rent_recd_upto
                        FROM all_receipts
                        WHERE receipts_generation_eff_to::date <= ?::date
                        ORDER BY unit_id, tenant_id, receipts_generation_eff_to DESC NULLS LAST
                    ),
                    paid_thru AS (
                        SELECT DISTINCT ON (unit_id, tenant_id)
                            unit_id, tenant_id, receipts_generation_eff_to AS paid_through
                        FROM all_receipts
                        WHERE receipts_generation_eff_from IS NOT NULL
                          AND receipts_generation_eff_from::date <= ?::date
                        ORDER BY unit_id, tenant_id, receipts_generation_eff_from DESC NULLS LAST
                    ),
                    monthly_col AS (
                        SELECT unit_id, tenant_id, SUM(receipts_generation_amt) AS collection_amount, SUM(CASE WHEN receipts_generation_paid_to_landlord THEN receipts_generation_amt ELSE 0 END) AS direct_deposit_amount
                        FROM all_receipts
                        WHERE receipts_generation_eff_from IS NOT NULL
                          AND DATE_TRUNC('month', receipts_generation_receipt_date::date) = DATE_TRUNC('month', ?::date)
                        GROUP BY unit_id, tenant_id
                    ),
                    occ_at_start AS (
                        -- tenant already in the unit on the 1st: a contract of the same tenant running
                        -- that day, even if it has ended since (a renewal is not a new occupancy, user 03/10/2026)
                        SELECT DISTINCT tc_oas.unit_id, tc_oas.tenant_id
                        FROM tenant_contracts tc_oas
                        JOIN building_units bu ON bu.id = tc_oas.unit_id
                        LEFT JOIN (SELECT contract_id, MAX(termination_date) AS termination_date
                                     FROM termination WHERE termination_date IS NOT NULL
                                    GROUP BY contract_id) td_oas ON td_oas.contract_id = tc_oas.id
                        WHERE (tc_oas.tenant_contract_status = 1 OR tc_oas.work_flow_processes_code = 108)
                          AND tc_oas.tenant_contract_start_date <= ?::date
                          AND (COALESCE(td_oas.termination_date, tc_oas.tenant_contract_valid_to_date) >= ?::date
                               OR (td_oas.termination_date IS NULL AND tc_oas.tenant_contract_valid_to_date IS NULL))
                    )
                    SELECT
                        bu.id AS unit_id,
                        ac.id AS contract_id,
                        bu.unit_no,
                        bu.unit_type,
                        COALESCE(t.tenant_name, 'VACANT') AS tenant_name,
                        ac.tenant_contract_start_date AS contract_start,
                        ac.tenant_contract_valid_to_date AS contract_end,
                        ac.contract_termination_date,
                        rr.rent_recd_upto,
                        pt.paid_through,
                        COALESCE(ac.tenant_contract_rent, 0) AS rent_per_month,
                        CASE WHEN ac.id IS NOT NULL THEN COALESCE(mc.collection_amount, 0) ELSE 0 END AS collection_amount, CASE WHEN ac.id IS NOT NULL THEN COALESCE(mc.direct_deposit_amount, 0) ELSE 0 END AS direct_deposit_amount,
                        COALESCE(ac.tenant_contract_rent, 0) AS income_amount,
                        0 AS outstanding_amount,
                        CASE WHEN os.unit_id IS NOT NULL THEN 1 ELSE 0 END AS occupied_at_month_start
                    FROM building_units bu
                    LEFT JOIN active_contracts ac ON ac.unit_id = bu.id
                    LEFT JOIN tenant t ON t.id = ac.tenant_id
                    LEFT JOIN rent_recd rr ON rr.unit_id = bu.id AND rr.tenant_id = ac.tenant_id
                    LEFT JOIN paid_thru pt ON pt.unit_id = bu.id AND pt.tenant_id = ac.tenant_id
                    LEFT JOIN monthly_col mc ON mc.unit_id = bu.id AND mc.tenant_id = ac.tenant_id
                    LEFT JOIN occ_at_start os ON os.unit_id = bu.id AND os.tenant_id = ac.tenant_id
                    ORDER BY bu.unit_no
                ", [
                    $building->id,  // building_units: building_id
                    $endDate,       // active_contracts: start_date <=
                    $startDate,     // active_contracts status=1: valid_to >=
                    $startDate,     // active_contracts status=0: effective_end >=
                    $endDate,       // all_receipts: receipt_date <=
                    $endDate,       // rent_recd: eff_to <=
                    $endDate,       // paid_thru: eff_from <=
                    $startDate,     // monthly_col: DATE_TRUNC month
                    $startDate,     // occ_at_start: start_date <=
                    $startDate,     // occ_at_start: valid_to >=
                ]);

                // Recalculate outstanding using 30/360 day-count convention.
                // Ceiling = MAX(end of next month after eff_to, report endDate)
                // This shows next unpaid period: tenant paid through eff_to, next due is eff_to+1 day onward.
                // Uses paid_through (eff_from-based) for calculation so receipts crossing month boundary are included;
                // rent_recd_upto (eff_to-based, capped at endDate) is only for display.
                foreach ($units as &$unit) {
                    $rent  = (float)($unit->rent_per_month ?? 0);
                    $effTo = !empty($unit->paid_through) ? $unit->paid_through : null;

                    // Prorate rent/income/collection for genuinely new occupancy starting mid-month.
                    // Skip proration if a contract was already active on the first day of the month
                    // (unit was occupied at month start = renewal/continuous occupancy, not new move-in).
                    if ($rent > 0 && !empty($unit->contract_start)) {
                        $contractStartTs  = strtotime($unit->contract_start);
                        $isNewOccupancy   = empty($unit->occupied_at_month_start);
                        if ($contractStartTs > strtotime($startDate) && $contractStartTs <= strtotime($endDate) && $isNewOccupancy) {
                            $startDay   = (int)date('j', $contractStartTs);
                            $startDay30 = ($startDay >= (int)date('t', $contractStartTs)) ? 30 : min($startDay, 30);
                            $proratedDays = 30 - $startDay30 + 1;
                            $rent = round($rent * $proratedDays / 30, 2);
                            $unit->rent_per_month = $rent;
                            $unit->income_amount  = $rent;
                            // collection = actual cash received, never capped by prorated rent
                        }
                    }

                    // Prorate rent/income for contracts terminated mid-month.
                    // Outstanding = max(0, pro_rated_income - collection) — no rollover for terminated tenants.
                    if ($rent > 0 && !empty($unit->contract_termination_date)) {
                        $terminationTs = strtotime($unit->contract_termination_date);
                        $startDateTs   = strtotime($startDate);
                        $endDateTs     = strtotime($endDate);
                        if ($terminationTs >= $startDateTs && $terminationTs < $endDateTs) {
                            $termDay    = (int)date('j', $terminationTs);
                            $termDay30  = ($termDay >= (int)date('t', $terminationTs)) ? 30 : min($termDay, 30);
                            $rent = round($rent * $termDay30 / 30, 2);
                            $unit->rent_per_month = $rent;
                            $unit->income_amount  = $rent;
                            $unit->outstanding_amount = max(0, round($rent - (float)($unit->collection_amount ?? 0), 2));
                            continue;
                        }
                    }

                    if ($rent <= 0) {
                        $unit->outstanding_amount = 0;
                        continue;
                    }

                    if (empty($effTo)) {
                        // No receipts at all — full month outstanding
                        $unit->outstanding_amount = $rent;
                        continue;
                    }

                    $effToTs  = strtotime($effTo);
                    $endDateTs = strtotime($endDate);

                    // If tenant has paid through or beyond the report month end — nothing outstanding
                    if ($effToTs >= $endDateTs) {
                        $unit->outstanding_amount = 0;
                        continue;
                    }

                    // Next period end = last day of month containing (eff_to + 1 day)
                    $nextDayTs     = $effToTs + 86400;
                    $nextPeriodEnd = date('Y-m-t', mktime(0, 0, 0, (int)date('n', $nextDayTs), 1, (int)date('Y', $nextDayTs)));

                    // Ceiling = later of next period end and report end date
                    $ceilingDate = (strtotime($nextPeriodEnd) > $endDateTs) ? $nextPeriodEnd : $endDate;
                    $ceilingTs   = strtotime($ceilingDate);

                    if ($effToTs >= $ceilingTs) {
                        $unit->outstanding_amount = 0;
                        continue;
                    }

                    $effToYear   = (int)date('Y', $effToTs);
                    $effToMonth  = (int)date('n', $effToTs);
                    $effToDay    = (int)date('j', $effToTs);
                    $effToDay30  = ($effToDay >= (int)date('t', $effToTs)) ? 30 : min($effToDay, 30);

                    $ceilingYear  = (int)date('Y', $ceilingTs);
                    $ceilingMonth = (int)date('n', $ceilingTs);
                    $ceilingDay   = (int)date('j', $ceilingTs);
                    $ceilingDay30 = ($ceilingDay >= (int)date('t', $ceilingTs)) ? 30 : min($ceilingDay, 30);

                    $days = ($ceilingYear - $effToYear) * 360
                          + ($ceilingMonth - $effToMonth) * 30
                          + ($ceilingDay30 - $effToDay30);

                    $unit->outstanding_amount = $days > 0 ? round($days * $rent / 30, 2) : 0;
                }
                unset($unit);

                // Old Outstanding — CTE-based (no correlated subqueries per row)
                $oldOutstanding = DB::select("
                    WITH building_units AS (
                        SELECT u.id, u.unit_no, ut.unit_types_name AS unit_type
                        FROM units u
                        LEFT JOIN unit_types ut ON ut.id = u.unit_type_id
                        WHERE u.building_id = ? AND u.unit_status = 1
                    ),
                    termination_dates AS (
                        SELECT contract_id, MAX(termination_date) AS termination_date
                        FROM termination
                        WHERE termination_date IS NOT NULL
                        GROUP BY contract_id
                    ),
                    expired_contracts AS (
                        SELECT DISTINCT ON (tc.unit_id, tc.tenant_id)
                            tc.id, tc.unit_id, tc.tenant_id, tc.tenant_contract_rent,
                            tc.tenant_contract_start_date, tc.tenant_contract_valid_to_date,
                            COALESCE(td.termination_date, tc.tenant_contract_valid_to_date) AS effective_end_date
                        FROM tenant_contracts tc
                        JOIN building_units bu ON bu.id = tc.unit_id
                        LEFT JOIN termination_dates td ON td.contract_id = tc.id
                        WHERE tc.tenant_contract_valid_to_date IS NOT NULL
                          AND COALESCE(td.termination_date, tc.tenant_contract_valid_to_date) < ?::date
                        ORDER BY tc.unit_id, tc.tenant_id, COALESCE(td.termination_date, tc.tenant_contract_valid_to_date) DESC NULLS LAST
                    ),
                    old_receipts AS (
                        SELECT
                            tc_r.unit_id,
                            tc_r.tenant_id,
                            rg.receipts_generation_eff_from,
                            rg.receipts_generation_eff_to,
                            rg.receipts_generation_receipt_date,
                            rg.receipts_generation_amt, rg.receipts_generation_paid_to_landlord
                        FROM receipts_generation rg
                        JOIN tenant_contracts tc_r ON tc_r.id = rg.tenant_contract_id
                        JOIN building_units bu ON bu.id = tc_r.unit_id
                        LEFT JOIN termination_dates td ON td.contract_id = tc_r.id
                        WHERE tc_r.tenant_contract_valid_to_date IS NOT NULL
                          AND COALESCE(td.termination_date, tc_r.tenant_contract_valid_to_date) < ?::date
                          AND rg.receipts_generation_status != 2
                          AND rg.deleted_at IS NULL
                          AND rg.receipts_generation_receipt_date::date <= ?::date
                    ),
                    rent_recd_old AS (
                        SELECT DISTINCT ON (unit_id, tenant_id)
                            unit_id, tenant_id, receipts_generation_eff_to AS rent_recd_upto
                        FROM old_receipts
                        WHERE receipts_generation_eff_from::date <= ?::date
                        ORDER BY unit_id, tenant_id, receipts_generation_eff_from DESC NULLS LAST
                    ),
                    paid_thru_old AS (
                        SELECT DISTINCT ON (unit_id, tenant_id)
                            unit_id, tenant_id, receipts_generation_eff_to AS paid_through
                        FROM old_receipts
                        WHERE receipts_generation_eff_from::date <= ?::date
                        ORDER BY unit_id, tenant_id, receipts_generation_eff_from DESC NULLS LAST
                    ),
                    monthly_col_old AS (
                        SELECT unit_id, tenant_id, SUM(receipts_generation_amt) AS collection_amount, SUM(CASE WHEN receipts_generation_paid_to_landlord THEN receipts_generation_amt ELSE 0 END) AS direct_deposit_amount
                        FROM old_receipts
                        WHERE receipts_generation_eff_from IS NOT NULL
                          AND DATE_TRUNC('month', receipts_generation_receipt_date::date) = DATE_TRUNC('month', ?::date)
                        GROUP BY unit_id, tenant_id
                    )
                    SELECT
                        bu.unit_no,
                        bu.unit_type,
                        t.tenant_name,
                        ec.tenant_contract_start_date AS contract_start,
                        ec.effective_end_date AS contract_end,
                        rr.rent_recd_upto,
                        pt.paid_through,
                        COALESCE(ec.tenant_contract_rent, 0) AS rent_per_month,
                        COALESCE(mc.collection_amount, 0) AS collection_amount, COALESCE(mc.direct_deposit_amount, 0) AS direct_deposit_amount,
                        0 AS income_amount,
                        0 AS outstanding_amount
                    FROM building_units bu
                    JOIN expired_contracts ec ON ec.unit_id = bu.id
                    JOIN tenant t ON t.id = ec.tenant_id
                    LEFT JOIN rent_recd_old rr ON rr.unit_id = bu.id AND rr.tenant_id = ec.tenant_id
                    LEFT JOIN paid_thru_old pt ON pt.unit_id = bu.id AND pt.tenant_id = ec.tenant_id
                    LEFT JOIN monthly_col_old mc ON mc.unit_id = bu.id AND mc.tenant_id = ec.tenant_id
                    -- still in the unit = a contract of this tenant running in the month, ended at its
                    -- termination date when it has one (same rule as the unit rows): an early-terminated
                    -- tenant's later receipts belong here (user, 26/10/2026)
                    WHERE NOT EXISTS (
                        SELECT 1 FROM tenant_contracts tc2
                        LEFT JOIN termination_dates td2 ON td2.contract_id = tc2.id
                        WHERE tc2.unit_id = bu.id
                          AND tc2.tenant_id = ec.tenant_id
                          AND tc2.tenant_contract_start_date <= ?::date
                          AND (COALESCE(td2.termination_date, tc2.tenant_contract_valid_to_date) >= ?::date
                               OR (td2.termination_date IS NULL AND tc2.tenant_contract_valid_to_date IS NULL))
                    )
                    -- legal cases are not part of this report at any stage, settlements included (user, 03/10/2026)
                    AND NOT EXISTS (
                        SELECT 1 FROM legal l
                        WHERE l.unit_id = bu.id AND l.tenant_id = ec.tenant_id
                    )
                    AND t.tenant_name NOT ILIKE '%-legal%' AND t.tenant_name NOT ILIKE '%-U.legal%'
                    ORDER BY bu.unit_no
                ", [
                    $building->id,  // building_units: building_id
                    $startDate,     // expired_contracts: effective_end_date < startDate
                    $startDate,     // old_receipts: effective_end_date < startDate
                    $endDate,       // old_receipts: receipt_date <=
                    $endDate,       // rent_recd_old: eff_from <=
                    $endDate,       // paid_thru_old: eff_from <=
                    $startDate,     // monthly_col_old: DATE_TRUNC month
                    $endDate,       // NOT EXISTS: start_date <=
                    $startDate,     // NOT EXISTS: valid_to >=
                ]);

                // Calculate outstanding for old outstanding units using same 30/360 formula
                // Uses paid_through (eff_from-based) for calculation; rent_recd_upto is display only (capped at endDate)
                // Cap paid_through at contract_end if it exceeds contract end date
                foreach ($oldOutstanding as &$unit) {
                    $rent          = (float)($unit->rent_per_month ?? 0);
                    $effTo         = $unit->paid_through ?? null;
                    $contractEnd   = $unit->contract_end ?? null;
                    $contractStart = $unit->contract_start ?? null;

                    if ($rent <= 0) {
                        $unit->outstanding_amount = 0;
                        continue;
                    }

                    // Cap paid_through at contract_end if paid_through > contract_end
                    if (!empty($effTo) && !empty($contractEnd)) {
                        if (strtotime($effTo) > strtotime($contractEnd)) {
                            $effTo = $contractEnd;
                        }
                    }

                    // If no receipts at all, use day before contract_start as virtual "last paid" date
                    // This means the entire contract period is outstanding
                    if (empty($effTo) && !empty($contractStart)) {
                        $effTo = date('Y-m-d', strtotime($contractStart) - 86400);
                        // Leave $unit->rent_recd_upto as null so it shows blank in Excel
                    }

                    // Use contract_end as the ceiling for outstanding calculation
                    $ceilingDate = !empty($contractEnd) ? $contractEnd : $endDate;

                    if (empty($effTo)) {
                        $unit->outstanding_amount = 0;
                        continue;
                    }

                    $effToTs   = strtotime($effTo);
                    $ceilingTs = strtotime($ceilingDate);

                    if ($effToTs >= $ceilingTs) {
                        $unit->outstanding_amount = 0;
                        continue;
                    }

                    $effToYear   = (int)date('Y', $effToTs);
                    $effToMonth  = (int)date('n', $effToTs);
                    $effToDay    = (int)date('j', $effToTs);
                    $lastDayOfEffToMonth = (int)date('t', $effToTs);
                    $effToDay30  = ($effToDay >= $lastDayOfEffToMonth) ? 30 : min($effToDay, 30);

                    $ceilingYear  = (int)date('Y', $ceilingTs);
                    $ceilingMonth = (int)date('n', $ceilingTs);
                    $ceilingDay   = (int)date('j', $ceilingTs);
                    $lastDayOfCeilingMonth = (int)date('t', $ceilingTs);
                    $ceilingDay30 = ($ceilingDay >= $lastDayOfCeilingMonth) ? 30 : min($ceilingDay, 30);

                    $days = ($ceilingYear - $effToYear) * 360
                          + ($ceilingMonth - $effToMonth) * 30
                          + ($ceilingDay30 - $effToDay30);

                    $unit->outstanding_amount = $days > 0 ? round($days * $rent / 30, 2) : 0;
                }
                unset($unit);

                // Keep rows that have an outstanding balance OR a collection in this month
                $oldOutstanding = array_values(array_filter($oldOutstanding, function ($u) {
                    return $u->outstanding_amount > 0 || (float)($u->collection_amount ?? 0) > 0;
                }));

                // Mark legal tenants in main units array (contract-level check:
                // only the specific contract in legal is marked red, not a later renewal)
                foreach ($units as &$unit) {
                    $unit->is_legal = !empty($unit->contract_id) && isset($legalContractIds[$unit->contract_id]);
                }
                unset($unit);

                // Legal tenants are not shown in this report (user, 03/10/2026): the separate
                // "legal tenant with an expired contract" rows were removed.
                // Rent paid before an incoming tenant's contract starts: collection of this month (user, 03/10/2026)
                $units = $this->nmrWithIncomingTenants($units, $building->id, $startDate, $endDate);
                $munTax = $this->nmrMunicipalTaxRows($building->id, $startDate);

                // Expenses — use pre-fetched batch (no per-month DB hit)
                $expenses = $expensesByMonth[$m] ?? [];

                // Occupancy — use pre-fetched batch (no per-month DB hit)
                $occ      = $occupiedByMonth[$m]  ?? ['occupied_residential' => 0, 'occupied_commercial' => 0];
                $newLeased = $newLeasedByMonth[$m] ?? ['new_leased_residential' => 0, 'new_leased_commercial' => 0];
                $occupancy = [
                    'total_units'            => $totalUnits,
                    'new_leased_residential' => $newLeased['new_leased_residential'],
                    'new_leased_commercial'  => $newLeased['new_leased_commercial'],
                    'occupied_residential'   => $occ['occupied_residential'],
                    'occupied_commercial'    => $occ['occupied_commercial'],
                    'vacant_residential'     => max(0, $totalResidentialUnits - $occ['occupied_residential']),
                    'vacant_commercial'      => max(0, $totalCommercialUnits - $occ['occupied_commercial']),
                    'evacuation_residential' => 0,
                    'evacuation_commercial'  => 0,
                ];
            } else {
                $units          = [];
                $munTax         = [];
                $oldOutstanding = [];
                $expenses       = [];
                $occupancy      = [
                    'total_units'            => 0,
                    'new_leased_residential' => 0,
                    'new_leased_commercial'  => 0,
                    'occupied_residential'   => 0,
                    'occupied_commercial'    => 0,
                    'vacant_residential'     => 0,
                    'vacant_commercial'      => 0,
                    'evacuation_residential' => 0,
                    'evacuation_commercial'  => 0,
                ];
            }

            $matched = $this->nmrMatchLandlordContract($landlordContractRows, $startDate, $endDate);
            $monthData[$m] = [
                'units'             => $units,
                'old_outstanding'   => $oldOutstanding ?? [],
                'expenses'          => $expenses,
                'occupancy'         => $occupancy,
                'cleaning_charge'   => $matched !== null ? (float) $matched->cleaning_charge : 0,
                'landlord_contract' => $matched,
                'building_management_id' => (int) $building->management_id,
                'mun_tax'           => $munTax ?? [],
            ];
        }

        $safeName  = preg_replace('/[^A-Za-z0-9_\-]/', '_', $building->building_name);
        $fileName  = $safeName . '_' . $year . '.xlsx';
        $filePath  = $tempDir . '/' . $safeName . '/' . $fileName;

        if (!file_exists(dirname($filePath))) {
            mkdir(dirname($filePath), 0755, true);
        }

        $content = \Excel::raw(
            new NormalManagementV2Export($monthData, $year, $building->building_name, $month),
            \Maatwebsite\Excel\Excel::XLSX
        );
        file_put_contents($filePath, $content);

        $files[] = [
            'path'    => $filePath,
            'name'    => $safeName . '/' . $fileName,
            'safeName' => $safeName,
        ];
    }

    if (count($files) === 1) {
        return response()->download($files[0]['path'], basename($files[0]['path']))->deleteFileAfterSend(true);
    }

    // Multiple buildings: create ZIP
    $zipFileName = 'Normal_Management_Report_' . $year . '.zip';
    $zipPath     = $tempDir . '/' . $zipFileName;
    $zip         = new ZipArchive();

    if ($zip->open($zipPath, ZipArchive::CREATE) === true) {
        foreach ($files as $file) {
            $zip->addFile($file['path'], $file['name']);
        }
        $zip->close();
    }

    // Cleanup individual files
    foreach ($files as $file) {
        if (file_exists($file['path'])) {
            unlink($file['path']);
        }
        $dir = dirname($file['path']);
        if (is_dir($dir) && count(scandir($dir)) === 2) {
            rmdir($dir);
        }
    }

    return response()->download($zipPath, $zipFileName)->deleteFileAfterSend(true);
}

/*
 *
 * Landlord Tax Invoice Report
 *
 */

public function showLandlordTaxInvoiceReport()
{
    // Building dropdown: every building the report can invoice (NMR v2 list
    // with an active landlord contract), each carrying its landlord so the
    // form can auto-fill the Landlord field when a building is chosen.
    $buildings = LandlordContract::with(['buildingInfo', 'vendorInfo'])
        ->where('landlord_contract_status', 1)
        ->whereIn('building_id', self::$nmrV2BuildingIds)
        ->orderBy('landlord_contract_valid_from_date', 'desc')
        ->get()
        ->unique('building_id')
        ->filter(function ($c) { return $c->buildingInfo && $c->vendorInfo; })
        ->map(function ($c) {
            // label/value are what jQuery UI autocomplete expects
            return [
                'id'          => $c->building_id,
                'label'       => $c->buildingInfo->building_name,
                'value'       => $c->buildingInfo->building_name,
                'vendor_id'   => $c->vendor_id,
                'vendor_name' => $c->vendorInfo->vendor_name,
            ];
        })
        ->sortBy('label')
        ->values();

    return view('backoffice::Reports.landlord_tax_invoice_report', compact('buildings'));
}

public function landlordTaxInvoiceReportStream(Request $request)
{
    // ── Kill all output buffering (critical for Apache + Windows / Laragon) ──
    @ini_set('output_buffering', 'off');
    @ini_set('zlib.output_compression', false);
    while (ob_get_level()) @ob_end_clean();
    ob_implicit_flush(true);

    header('Content-Type: text/event-stream');
    header('Cache-Control: no-cache, no-store');
    header('X-Accel-Buffering: no');
    header('Content-Encoding: none');
    header('Connection: keep-alive');

    session()->save();

    ini_set('memory_limit', '512M');
    set_time_limit(600);

    echo ': ' . str_repeat(' ', 4096) . "\n\n";
    flush();

    $send = function (array $data): void {
        echo 'data: ' . json_encode($data) . "\n\n";
        flush();
    };

    try {
        $fromDate = $request->input('from_date');
        $toDate   = $request->input('to_date');
        $vendorId = (int) $request->input('vendor_id');

        $vendor = Vendor::find($vendorId);
        if (!$vendor || !$fromDate || !$toDate) {
            $send(['pct' => 100, 'msg' => 'Invalid request — missing landlord or dates.', 'done' => true, 'error' => true]);
            exit;
        }

        $fromTsCheck = strtotime($fromDate);
        $toTsCheck   = strtotime($toDate);
        if ($fromTsCheck === false || $toTsCheck === false || $fromTsCheck > $toTsCheck) {
            $send(['pct' => 100, 'msg' => 'Invalid request — dates are invalid or the from-date is after the to-date.', 'done' => true, 'error' => true]);
            exit;
        }
        $spanMonths = ((int) date('Y', $toTsCheck) - (int) date('Y', $fromTsCheck)) * 12
            + ((int) date('n', $toTsCheck) - (int) date('n', $fromTsCheck));
        if ($spanMonths > 24) {
            $send(['pct' => 100, 'msg' => 'Invalid request — date range cannot span more than 24 months.', 'done' => true, 'error' => true]);
            exit;
        }

        $contracts = $this->landlordTaxInvoiceEligibleContracts($vendorId, $fromDate, $toDate);

        // Optional building filter — blank means all of the landlord's buildings.
        $buildingId = (int) $request->input('building_id');
        if ($buildingId) {
            $contracts = $contracts->where('building_id', $buildingId)->values();
        }

        if ($contracts->isEmpty()) {
            $send(['pct' => 100, 'msg' => 'No eligible (Normal-management) buildings found for this landlord.', 'done' => true, 'error' => true]);
            exit;
        }

        $totalBuildings = $contracts->count();
        $send(['pct' => 1, 'msg' => 'Preparing — ' . $totalBuildings . ' invoice' . ($totalBuildings !== 1 ? 's' : '') . ' to generate']);

        $tempDir = storage_path('app/temp/landlord_tax_invoice_' . uniqid());
        if (!file_exists($tempDir) && !mkdir($tempDir, 0755, true)) {
            $send(['pct' => 100, 'msg' => 'Failed to create temp directory', 'done' => true, 'error' => true]);
            exit;
        }
        $files = [];

        foreach ($contracts as $idx => $contract) {
            $building = $contract->buildingInfo;
            if (!$building) continue;

            $pctNow = (int) round(1 + ($idx / $totalBuildings) * 88);
            $send(['pct' => $pctNow, 'msg' => 'Processing ' . $building->building_name . ' (' . ($idx + 1) . ' / ' . $totalBuildings . ')']);

            $amounts = $this->landlordTaxInvoiceLineAmounts($building, $fromDate, $toDate, $vendorId);

            $mgmtAmount     = $amounts['management_fee'];
            $cleanAmount    = $amounts['cleaning_charge'];
            $repairAmount   = $amounts['repair_maintenance'];
            $facilityAmount = $amounts['facility_management_fee'];
            $renewalAmount  = $amounts['renewal_fee'];
            $newLeaseAmount = $amounts['new_leasing_fee'];
            $periodLabel    = $amounts['period_label'];

            $lines = [
                ['desc' => 'MANAGEMENT FEES FOR ' . $periodLabel, 'amount' => $mgmtAmount],
                ['desc' => "CLEANING CHARGES FOR " . $periodLabel, 'amount' => $cleanAmount],
                ['desc' => 'REPAIR AND MAINTENANCE CHARGES', 'amount' => $repairAmount],
            ];
            // Only printed when non-zero for the invoiced period — e.g. no
            // "Renewal Fee" line if no renewal happened in this building
            // during the requested from_date/to_date range.
            if ($facilityAmount > 0) {
                $lines[] = ['desc' => 'FACILITY MANAGEMENT FEE FOR ' . $periodLabel, 'amount' => $facilityAmount];
            }
            if ($renewalAmount > 0) {
                $lines[] = ['desc' => 'RENEWAL FEE FOR ' . $periodLabel, 'amount' => $renewalAmount];
            }
            if ($newLeaseAmount > 0) {
                $lines[] = ['desc' => 'NEW LEASING FEE FOR ' . $periodLabel, 'amount' => $newLeaseAmount];
            }
            foreach ($lines as &$line) {
                $line['qty']   = 1.000;
                $line['unit_price'] = $line['amount'];
                $line['vat']   = round($line['amount'] * 0.05, 3);
                $line['total'] = round($line['amount'] + $line['vat'], 3);
            }
            unset($line);

            $totalAmount = round(array_sum(array_column($lines, 'amount')), 3);
            $totalVat    = round(array_sum(array_column($lines, 'vat')), 3);
            $totalDue    = round(array_sum(array_column($lines, 'total')), 3);

            $data = [
                'vendor'       => $vendor,
                'building'     => $building,
                'lines'        => $lines,
                'totalAmount'  => $totalAmount,
                'totalVat'     => $totalVat,
                'totalDue'     => $totalDue,
                'invoiceDate'  => date('d.m.Y', strtotime($toDate)),
                'deliveryDate' => date('d.m.Y', strtotime($toDate)),
                'paymentDate'  => Carbon::parse($toDate)->addMonthNoOverflow()->format('d.m.Y'),
                'amountInWords' => $this->landlordTaxInvoiceAmountInWords($totalDue),
            ];

            $pdf = \PDF::loadView('backoffice::Reports.landlord_tax_invoice_pdf', $data)->setPaper('a4', 'portrait');

            $safeVendor   = preg_replace('/[^A-Za-z0-9_\-]/', '_', $vendor->vendor_name);
            $safeBuilding = preg_replace('/[^A-Za-z0-9_\-]/', '_', $building->building_name);
            $fileName     = $safeVendor . '_' . $safeBuilding . '_' . $building->id . '_TaxInvoice.pdf';
            $filePath     = $tempDir . '/' . $fileName;
            $pdf->save($filePath);

            $files[] = ['path' => $filePath, 'name' => $fileName];

            $send(['pct' => (int) round(1 + (($idx + 1) / $totalBuildings) * 88), 'msg' => 'Done: ' . $building->building_name]);
        }

        if (empty($files)) {
            $send(['pct' => 100, 'msg' => 'No invoices could be generated.', 'done' => true, 'error' => true]);
            exit;
        }

        if (count($files) === 1) {
            $finalPath = $files[0]['path'];
            $finalName = $files[0]['name'];
        } else {
            $send(['pct' => 92, 'msg' => 'Creating ZIP archive…']);
            $zipFileName = 'Landlord_Tax_Invoices_' . preg_replace('/[^A-Za-z0-9_\-]/', '_', $vendor->vendor_name) . '.zip';
            $zipPath     = $tempDir . '/' . $zipFileName;
            $zip = new \ZipArchive();
            if ($zip->open($zipPath, \ZipArchive::CREATE) === true) {
                foreach ($files as $f) { $zip->addFile($f['path'], $f['name']); }
                $zip->close();
            }
            foreach ($files as $f) {
                if (file_exists($f['path'])) unlink($f['path']);
            }
            $finalPath = $zipPath;
            $finalName = $zipFileName;
        }

        $token = uniqid('ltir_', true);
        cache()->put('ltir_dl_' . $token, ['path' => $finalPath, 'name' => $finalName], now()->addMinutes(5));

        $send(['pct' => 100, 'msg' => 'Complete! Starting download…', 'done' => true, 'token' => $token]);
        exit;
    } catch (\Throwable $e) {
        $send(['pct' => 100, 'msg' => 'Report failed: ' . $e->getMessage(), 'done' => true, 'error' => true]);
        exit;
    }
}

public function landlordTaxInvoiceReportDownload(string $token)
{
    $info = cache()->get('ltir_dl_' . $token);
    abort_if(!$info || !file_exists($info['path']), 404, 'File not found or expired.');
    return response()->download($info['path'], $info['name'])->deleteFileAfterSend(true);
}

/**
 * Landlord contracts for the given vendor, restricted to buildings in the
 * Normal Management Report v2 building list. All management types
 * (Comprehensive, Normal, Commission) are included.
 */
private function landlordTaxInvoiceEligibleContracts(int $vendorId, string $fromDate, string $toDate): \Illuminate\Support\Collection
{
    return LandlordContract::with('buildingInfo')
        ->where('vendor_id', $vendorId)
        ->where('landlord_contract_status', 1)
        ->whereIn('building_id', self::$nmrV2BuildingIds)
        ->where('landlord_contract_valid_from_date', '<=', $toDate)
        ->where(function ($q) use ($fromDate) {
            $q->whereNull('landlord_contract_valid_to_date')->orWhere('landlord_contract_valid_to_date', '>=', $fromDate);
        })
        ->get()
        ->unique('building_id')
        ->values();
}

/**
 * Every {year, month} pair the given date range touches, in order.
 * E.g. 2026-06-15..2026-07-10 returns [{2026,6}, {2026,7}].
 */
public function monthsTouchedByRange(string $fromDate, string $toDate): array
{
    $result = [];
    $cursor = new \DateTime(date('Y-m-01', strtotime($fromDate)));
    $end    = new \DateTime(date('Y-m-01', strtotime($toDate)));
    while ($cursor <= $end) {
        $result[] = ['year' => (int) $cursor->format('Y'), 'month' => (int) $cursor->format('n')];
        $cursor->modify('+1 month');
    }
    return $result;
}

/**
 * Sums Management Fee, Cleaning Charges, and Repair & Maintenance for one
 * building over the given date range, reusing buildNormalManagementMonthData()
 * per distinct year the range touches. The applicable landlord contract can
 * change month to month, so each total is accumulated per month rather than
 * assuming one contract covers the whole range. Returns
 * ['management_fee' => float, 'cleaning_charge' => float, 'repair_maintenance' => float,
 *  'period_label' => string].
 */
public function landlordTaxInvoiceLineAmounts(\Modules\Masters\Entities\Building $building, string $fromDate, string $toDate, int $vendorId): array
{
    $monthsTouched = $this->monthsTouchedByRange($fromDate, $toDate);

    $byYear = [];
    foreach ($monthsTouched as $mt) {
        $byYear[$mt['year']][] = $mt['month'];
    }

    $managementFee = 0.0;
    $totalCleaning = 0.0;
    $totalExpenses = 0.0;
    $totalFacility = 0.0;
    $totalRenewal = 0.0;
    $totalNewLeasing = 0.0;
    foreach ($byYear as $yr => $months) {
        $monthData = $this->buildNormalManagementMonthData($building, $yr, $months);
        foreach ($months as $m) {
            $data = $monthData[$m] ?? null;
            if (!$data) continue;

            $totalCleaning += (float) ($data['cleaning_charge'] ?? 0);

            $lc = $data['landlord_contract'] ?? null;
            if ($lc === null) continue;
            // The applicable landlord contract can belong to a different vendor
            // than the one this report is being generated for (e.g. the building
            // changed landlords) — skip the management-fee accumulation for this
            // month rather than billing using another landlord's contract terms.
            if ((int) $lc->vendor_id !== (int) $vendorId) continue;

            // Facility Management Fee, Renewal Fee, and New Leasing Fee are also
            // contract-derived (like Management Fee), so they must respect the
            // same vendor-ownership guard — accumulate only after it, not before.
            $totalFacility   += (float) ($data['facility_management_fee'] ?? 0);
            $totalRenewal    += (float) ($data['renewal_fee'] ?? 0);
            $totalNewLeasing += (float) ($data['new_leasing_fee'] ?? 0);

            // Fixed, or a percentage of the month's income / collection (shared with the consolidated sheet)
            $managementFee += NormalManagementConsolidateSheet::managementFee($data);
        }
    }

    // Repair & Maintenance on the Tax Invoice is the IN-HOUSE portion only
    // (maintenance-invoice rows generated from a technician service report).
    // The sub-contractor portion is billed on the Other Deductions invoice
    // (landlordSubcontractorRepairMaintenanceAmount()), so summing every
    // Routine & Maintenance expense here would bill it twice. Summed over the
    // same whole calendar months as the other lines.
    $firstTouched = $monthsTouched[0];
    $lastTouched  = $monthsTouched[count($monthsTouched) - 1];
    $rmFrom = sprintf('%04d-%02d-01', $firstTouched['year'], $firstTouched['month']);
    $rmTo   = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $lastTouched['year'], $lastTouched['month'])));
    $totalExpenses = $this->landlordInhouseRepairMaintenanceAmount($building->id, $rmFrom, $rmTo);

    // Period label for the line descriptions. Amounts are summed over whole
    // calendar months touched by the range (see $monthsTouched above), so the
    // label must reflect those months rather than the exact day-range — an
    // exact-day label would misleadingly imply a shorter billing period than
    // what is actually being charged.
    $fromTs = strtotime($fromDate);
    $toTs   = strtotime($toDate);
    $isCleanCalendarMonth = date('Y-m-d', $fromTs) === date('Y-m-01', $fromTs)
        && date('Y-m-d', $toTs) === date('Y-m-t', $toTs)
        && date('Y-m', $fromTs) === date('Y-m', $toTs);
    if ($isCleanCalendarMonth || count($monthsTouched) === 1) {
        $labelTs = $isCleanCalendarMonth
            ? $fromTs
            : mktime(0, 0, 0, $monthsTouched[0]['month'], 1, $monthsTouched[0]['year']);
        $periodLabel = strtoupper(date('M', $labelTs)) . "'" . date('y', $labelTs);
    } else {
        $first   = $monthsTouched[0];
        $last    = $monthsTouched[count($monthsTouched) - 1];
        $firstTs = mktime(0, 0, 0, $first['month'], 1, $first['year']);
        $lastTs  = mktime(0, 0, 0, $last['month'], 1, $last['year']);
        $periodLabel = strtoupper(date('M', $firstTs)) . "'" . date('y', $firstTs)
            . '-' . strtoupper(date('M', $lastTs)) . "'" . date('y', $lastTs);
    }

    return [
        'management_fee'          => round($managementFee, 3),
        'cleaning_charge'         => round($totalCleaning, 3),
        'repair_maintenance'      => round($totalExpenses, 3),
        'facility_management_fee' => round($totalFacility, 3),
        'renewal_fee'             => round($totalRenewal, 3),
        'new_leasing_fee'         => round($totalNewLeasing, 3),
        'period_label'            => $periodLabel,
    ];
}

/**
 * Sums Mun Tax, Elect & Water, Dewatering, AMC/Repair for A/C Units, and
 * AMC for F.A.S for one building over the given date range, reusing
 * buildNormalManagementMonthData() the same way landlordTaxInvoiceLineAmounts()
 * does for Repair & Maintenance - same building-level expense source, just
 * matched against different expense_name categories. No vendor-ownership
 * guard is applied here (unlike Management Fee) because these are
 * building-level utility/AMC expenses, not contract-derived fees.
 */
public function landlordOtherDeductionsLineAmounts(\Modules\Masters\Entities\Building $building, string $fromDate, string $toDate): array
{
    $monthsTouched = $this->monthsTouchedByRange($fromDate, $toDate);

    $byYear = [];
    foreach ($monthsTouched as $mt) {
        $byYear[$mt['year']][] = $mt['month'];
    }

    $munTax = $electWater = $dewatering = $acMaintenance = $fas = 0.0;
    foreach ($byYear as $yr => $months) {
        $monthData = $this->buildNormalManagementMonthData($building, $yr, $months);
        foreach ($months as $m) {
            $data = $monthData[$m] ?? null;
            if (!$data) continue;

            foreach ($data['expenses'] ?? [] as $exp) {
                switch ($exp->expense_name) {
                    case 'MUNICIPAL TAX':
                        $munTax += (float) $exp->expense_amount;
                        break;
                    case 'ELECTRICITY & WATER':
                        $electWater += (float) $exp->expense_amount;
                        break;
                    case 'DEWATERING':
                        $dewatering += (float) $exp->expense_amount;
                        break;
                    case 'A C MAINTENANCE':
                    case 'CIT - AC MAINTENANCE':        // renamed to the AMC account name (04/10/2026)
                    case 'A C MAINTENANCE - A M C':
                        $acMaintenance += (float) $exp->expense_amount;
                        break;
                    case 'FIRE ALARM SYSTEM MAINT.':
                    case 'CIT - FIRE ALARAM SYSTEM MAINT.':
                    case 'FIRE ALARAM SYSTEM MAINT. - A M C':
                        $fas += (float) $exp->expense_amount;
                        break;
                }
            }
        }
    }

    return [
        'mun_tax_charges'       => round($munTax, 3),
        'elect_water_charges'   => round($electWater, 3),
        'dewatering_charges'    => round($dewatering, 3),
        'ac_amc_repair_charges' => round($acMaintenance, 3),
        'fas_amc_charges'       => round($fas, 3),
    ];
}

/**
 * Dewatering for one building over the given date range, split by the month
 * each bill is FOR rather than the month it was entered. Vendors often bill
 * several months late, so e.g. July can hold Mar-Jun bills too. Returns
 * Other Deductions lines [['description' => ..., 'amount' => ...], ...]:
 *   "DE-WATERING CHARGES FOR JUL'26"            bills for the invoiced month(s)
 *   "DE-WATERING CHARGES FROM MAR'26 TO JUN'26" bills for any other month
 * The amounts sum to landlordOtherDeductionsLineAmounts()['dewatering_charges']
 * (same rows: DEWATERING expense head, maintenance invoices + GL journals).
 * There is no service-period column, so the month is read from the
 * description (see serviceMonthsFromText()); if none is found the document
 * date's month is used.
 */
public function landlordDewateringLines(\Modules\Masters\Entities\Building $building, string $fromDate, string $toDate): array
{
    $monthsTouched = $this->monthsTouchedByRange($fromDate, $toDate);
    $first = $monthsTouched[0];
    $last  = $monthsTouched[count($monthsTouched) - 1];
    $rangeFrom = sprintf('%04d-%02d-01', $first['year'], $first['month']);
    $rangeTo   = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $last['year'], $last['month'])));

    $rows = DB::select("
        SELECT doc_date, amount, txt FROM (
            SELECT mi.maintenance_invoice_date AS doc_date, CAST(mid.debit_amt AS NUMERIC) AS amount,
                   CONCAT_WS(' ', mi.maintenance_invoice_desc, mid.invoice_desc) AS txt
            FROM maintenance_invoice_details mid
            JOIN maintenance_invoices mi ON mi.id = mid.maintenance_invoice_id
            JOIN acc_codes ac ON ac.id = mid.ac_codes_id
            JOIN expense_head eh ON eh.acc_codes_id = ac.id
            WHERE mid.building_id = ? AND eh.expense_name = 'DEWATERING'
              AND mi.maintenance_invoice_date BETWEEN ? AND ?
              AND mi.maintenance_invoice_status != 2 AND mi.deleted_at IS NULL
            UNION ALL
            SELECT gl.doc_date, CAST(gld.debit_amt AS NUMERIC),
                   CONCAT_WS(' ', gl.general_ledger_desc, gld.description)
            FROM general_ledger_dim gld
            JOIN general_ledgers gl ON gl.id = gld.general_ledger_id
            JOIN acc_codes ac ON ac.id = gld.account_id
            JOIN expense_head eh ON eh.acc_codes_id = ac.id
            WHERE gld.building_id = ? AND eh.expense_name = 'DEWATERING'
              AND gl.doc_date BETWEEN ? AND ?
              AND gl.general_ledger_status != 2 AND gl.deleted_at IS NULL
        ) src
    ", [$building->id, $rangeFrom, $rangeTo, $building->id, $rangeFrom, $rangeTo]);

    // 'YYYY-MM' keys of the invoiced period.
    $periodKeys = [];
    foreach ($monthsTouched as $mt) {
        $periodKeys[] = sprintf('%04d-%02d', $mt['year'], $mt['month']);
    }

    $current = 0.0;
    $other = 0.0;
    $otherKeys = [];
    foreach ($rows as $row) {
        $keys = $this->serviceMonthsFromText((string) $row->txt);
        if (empty($keys)) {
            $keys = [date('Y-m', strtotime($row->doc_date))];
        }
        if (count(array_diff($keys, $periodKeys)) === 0) {
            $current += (float) $row->amount;
        } else {
            $other += (float) $row->amount;
            $otherKeys = array_merge($otherKeys, $keys);
        }
    }

    $label = function ($key) {
        return strtoupper(date('M', strtotime($key . '-01'))) . "'" . date('y', strtotime($key . '-01'));
    };
    $span = function (array $keys) use ($label) {
        sort($keys);
        $from = reset($keys);
        $to   = end($keys);
        return $from === $to ? 'FOR ' . $label($from) : 'FROM ' . $label($from) . ' TO ' . $label($to);
    };

    $lines = [];
    if ($current > 0 || $other == 0) {
        $lines[] = ['description' => 'DE-WATERING CHARGES ' . $span($periodKeys), 'amount' => round($current, 3)];
    }
    if ($other != 0) {
        $lines[] = ['description' => 'DE-WATERING CHARGES ' . $span($otherKeys), 'amount' => round($other, 3)];
    }
    return $lines;
}

/**
 * Other Deductions lines for A/C, F.A.S and lift bills, each split into AMC and
 * Repair & Maintenance (08/10/2026: Bait Rawan Aug'26 lift AMC was missing and
 * A/C AMC + repair were one line). Same rows as the report's expenses (maintenance
 * invoices + GL journals). From NormalManagementConsolidateSheet::AMC_CODES_FROM
 * the account decides (22307/22308/22309 = AMC); before it AMC and repair bills
 * sat on one account, so the bill text decides ("AMC" = AMC, else repair).
 * Only non-zero lines are returned, in a fixed order.
 */
public function landlordAmcRepairLines(\Modules\Masters\Entities\Building $building, string $fromDate, string $toDate): array
{
    $monthsTouched = $this->monthsTouchedByRange($fromDate, $toDate);
    $first = $monthsTouched[0];
    $last  = $monthsTouched[count($monthsTouched) - 1];
    $rangeFrom = sprintf('%04d-%02d-01', $first['year'], $first['month']);
    $rangeTo   = date('Y-m-t', strtotime(sprintf('%04d-%02d-01', $last['year'], $last['month'])));

    $heads = [
        'A C MAINTENANCE' => 'ac', 'CIT - AC MAINTENANCE' => 'ac', 'A C MAINTENANCE - A M C' => 'ac',
        'FIRE ALARM SYSTEM MAINT.' => 'fas', 'CIT - FIRE ALARAM SYSTEM MAINT.' => 'fas', 'FIRE ALARAM SYSTEM MAINT. - A M C' => 'fas',
        'LIFT & ESCALATORS MAINT.' => 'lift', 'CIT - LIFT & ESCALATORS MAINT.' => 'lift', 'LIFT & ESCALATORS MAINT. - A M C' => 'lift',
    ];
    $in = implode(',', array_fill(0, count($heads), '?'));
    $names = array_keys($heads);

    $rows = DB::select("
        SELECT expense_name, acc_code, doc_date, amount, txt FROM (
            SELECT eh.expense_name, ac.acc_code_val AS acc_code, mi.maintenance_invoice_date AS doc_date,
                   CAST(mid.debit_amt AS NUMERIC) AS amount,
                   CONCAT_WS(' ', mi.maintenance_invoice_desc, mid.invoice_desc) AS txt
            FROM maintenance_invoice_details mid
            JOIN maintenance_invoices mi ON mi.id = mid.maintenance_invoice_id
            JOIN acc_codes ac ON ac.id = mid.ac_codes_id
            JOIN expense_head eh ON eh.acc_codes_id = ac.id
            WHERE mid.building_id = ? AND eh.expense_name IN ($in)
              AND mi.maintenance_invoice_date BETWEEN ? AND ?
              AND mi.maintenance_invoice_status != 2 AND mi.deleted_at IS NULL
            UNION ALL
            SELECT eh.expense_name, ac.acc_code_val, gl.doc_date, CAST(gld.debit_amt AS NUMERIC),
                   CONCAT_WS(' ', gl.general_ledger_desc, gld.description)
            FROM general_ledger_dim gld
            JOIN general_ledgers gl ON gl.id = gld.general_ledger_id
            JOIN acc_codes ac ON ac.id = gld.account_id
            JOIN expense_head eh ON eh.acc_codes_id = ac.id
            WHERE gld.building_id = ? AND eh.expense_name IN ($in)
              AND gl.doc_date BETWEEN ? AND ?
              AND gl.general_ledger_status != 2 AND gl.deleted_at IS NULL
        ) src
    ", array_merge([$building->id], $names, [$rangeFrom, $rangeTo, $building->id], $names, [$rangeFrom, $rangeTo]));

    $sums = [];
    foreach ($rows as $row) {
        if (in_array((int) $row->acc_code, NormalManagementConsolidateSheet::AMC_CODES, true)) {
            $amc = true;
        } elseif ($row->doc_date >= NormalManagementConsolidateSheet::AMC_CODES_FROM) {
            $amc = false;
        } else {
            $amc = (bool) preg_match('/\bAMC\b/i', (string) $row->txt);
        }
        $key = $heads[$row->expense_name] . ($amc ? '_amc' : '_repair');
        $sums[$key] = ($sums[$key] ?? 0) + (float) $row->amount;
    }

    $labels = [
        'ac_amc'      => 'AMC FOR A/C UNITS',
        'ac_repair'   => 'REPAIR AND MAINTENANCE CHARGES FOR A/C UNITS',
        'fas_amc'     => 'AMC FOR F.A.S',
        'fas_repair'  => 'REPAIR AND MAINTENANCE CHARGES FOR F.A.S',
        'lift_amc'    => 'AMC FOR LIFT',
        'lift_repair' => 'REPAIR AND MAINTENANCE CHARGES FOR LIFT',
    ];
    $lines = [];
    foreach ($labels as $key => $label) {
        if (round($sums[$key] ?? 0, 3) != 0) {
            $lines[] = ['description' => $label, 'amount' => round($sums[$key], 3)];
        }
    }
    return $lines;
}

/**
 * 'YYYY-MM' months named in free text such as "for Mar'26", "June'2026",
 * "APRIL'25", "June;2026", "DEC'24 TO JAN'25" or "01.08.25 TO 15.08.25". A month name
 * must be followed by a 2- or 4-digit year so stray words ("may") don't
 * count. Returns [] when no month is found.
 */
public function serviceMonthsFromText(string $text): array
{
    $months = ['JAN' => 1, 'FEB' => 2, 'MAR' => 3, 'APR' => 4, 'MAY' => 5, 'JUN' => 6,
               'JUL' => 7, 'AUG' => 8, 'SEP' => 9, 'OCT' => 10, 'NOV' => 11, 'DEC' => 12];
    $keys = [];

    if (preg_match_all("/\\b(JAN(?:UARY)?|FEB(?:RUARY)?|MAR(?:CH)?|APR(?:IL)?|MAY|JUNE?|JULY?|AUG(?:UST)?|SEPT?(?:EMBER)?|OCT(?:OBER)?|NOV(?:EMBER)?|DEC(?:EMBER)?)\\s*['\\x{2019}`\\-\\/;,. ]?\\s*(\\d{4}|\\d{2})\\b/iu", $text, $m, PREG_SET_ORDER)) {
        foreach ($m as $hit) {
            $year = (int) $hit[2];
            if ($year < 100) $year += 2000;
            $keys[] = sprintf('%04d-%02d', $year, $months[strtoupper(substr($hit[1], 0, 3))]);
        }
    }
    if (empty($keys) && preg_match_all('/\b(\d{1,2})[.\/-](\d{1,2})[.\/-](\d{4}|\d{2})\b/', $text, $m, PREG_SET_ORDER)) {
        foreach ($m as $hit) {
            $month = (int) $hit[2];
            $year  = (int) $hit[3];
            if ($month < 1 || $month > 12) continue;
            if ($year < 100) $year += 2000;
            $keys[] = sprintf('%04d-%02d', $year, $month);
        }
    }

    return array_values(array_unique($keys));
}

/**
 * Sums Repair & Maintenance charges billed by a sub-contractor (i.e. NOT
 * generated from an in-house technician service report) for one building
 * over the given date range - same in-house/sub-contractor signal
 * (mid.service_report_id) as Maintenance Invoice Report v2
 * (MaintenanceReportController::maintenanceInvoiceReportV2Query()).
 *
 * NOTE: no vendor filter here. maintenance_invoices.vendor_id only ever
 * holds CONTRACTOR vendor ids, never the LANDLORD vendor id this method's
 * caller has on hand (landlord_contract.vendor_id points at a vendor with
 * vendor_type_id = 2, disjoint from the vendor_type_id = 1 contractors on
 * maintenance_invoices) - filtering on it can never match anything.
 * Repair & Maintenance expenses are billed against the building, not tied
 * to which landlord owns it, matching how the in-house Repair &
 * Maintenance line (landlordTaxInvoiceLineAmounts()) and the other
 * Other-Deductions lines (landlordOtherDeductionsLineAmounts()) already
 * work - both scope by building only. Scoping is instead done by expense
 * category (same two Routine & Maintenance expense_name values as the
 * in-house R&M line) joined the same way buildNormalManagementMonthData()
 * joins maintenance_invoice_details -> maintenance_invoices -> acc_codes
 * -> expense_head, plus mid.service_report_id IS NULL to select only the
 * sub-contractor-billed portion (the in-house portion, service_report_id
 * IS NOT NULL, is billed on the Tax Invoice via
 * landlordInhouseRepairMaintenanceAmount()).
 */
public function landlordSubcontractorRepairMaintenanceAmount(int $buildingId, string $fromDate, string $toDate): float
{
    return $this->landlordRepairMaintenanceAmount($buildingId, $fromDate, $toDate, false);
}

/**
 * In-house counterpart of landlordSubcontractorRepairMaintenanceAmount():
 * Routine & Maintenance maintenance-invoice rows generated from a technician
 * service report (mid.service_report_id IS NOT NULL) - the "In-house"
 * expense type in Expense Details Report v2. Feeds the Tax Invoice's
 * Repair & Maintenance line.
 */
public function landlordInhouseRepairMaintenanceAmount(int $buildingId, string $fromDate, string $toDate): float
{
    return $this->landlordRepairMaintenanceAmount($buildingId, $fromDate, $toDate, true);
}

private function landlordRepairMaintenanceAmount(int $buildingId, string $fromDate, string $toDate, bool $inhouse): float
{
    $serviceReportFilter = $inhouse ? 'mid.service_report_id IS NOT NULL' : 'mid.service_report_id IS NULL';
    $row = DB::selectOne("
        SELECT COALESCE(SUM(CAST(mid.debit_amt AS NUMERIC)), 0) AS total
        FROM maintenance_invoice_details mid
        JOIN maintenance_invoices mi ON mi.id = mid.maintenance_invoice_id
        JOIN acc_codes ac ON ac.id = mid.ac_codes_id
        JOIN expense_head eh ON eh.acc_codes_id = ac.id
        WHERE mid.building_id = ?
          AND eh.expense_name IN ('ROUTINE & MAINTENANCE EXPENSES', 'CIT - ROUTINE & MAINTENANCE EXPENSES')
          AND mi.maintenance_invoice_date BETWEEN ? AND ?
          AND mi.maintenance_invoice_status != 2 AND mi.deleted_at IS NULL
          AND {$serviceReportFilter}
    ", [$buildingId, $fromDate, $toDate]);

    return round((float) ($row->total ?? 0), 3);
}

/**
 * "Omani Riyals <words> & Bzs <NNN>/1000 only" — format matches the reference
 * Tax Invoice sample; reuses the numberToWords() global helper
 * (config/function.php) also used by RentReceiptGenerationController::printPreview()
 * for a similar amount-in-words line.
 */
public function landlordTaxInvoiceAmountInWords(float $total): string
{
    $parts   = explode('.', number_format($total, 3, '.', ''));
    $whole   = (int) $parts[0];
    $baisa   = $parts[1] ?? '000';
    return 'Omani Riyals ' . ucwords(numberToWords($whole)) . ' & Bzs ' . $baisa . '/1000 only';
}

/*
 *
 * Normal Management Report v2 — SSE progress stream
 *
 */

/** Landlord contracts of a building, oldest first (Normal Management Report V2). */
private function nmrLandlordContracts($buildingId)
{
    return DB::select("
        SELECT landlord_contract_status AS status,
               landlord_contract_valid_from_date AS valid_from,
               landlord_contract_valid_to_date AS valid_to,
               landlord_contract_cleaning_charge AS cleaning_charge,
               management_method,
               landlord_contract_percentage,
               landlord_contract_management_fee,
               vendor_id,
               landlord_contract_facility_management_fee AS facility_management_fee,
               landlord_contract_renewal_fee AS renewal_fee,
               landlord_contract_new_leasing_fee_type AS new_leasing_fee_type,
               landlord_contract_new_leasing_fee AS new_leasing_fee
        FROM landlord_contract
        WHERE building_id = ?
        ORDER BY landlord_contract_valid_from_date
    ", [$buildingId]);
}

/**
 * The landlord contract that covers a month: prefer an active (status=1) one
 * when several overlap, otherwise the most recent overlapping row.
 */
private function nmrMatchLandlordContract(array $rows, $startDate, $endDate)
{
    $matched = null;
    foreach ($rows as $lc) {
        if ($lc->valid_from !== null && $lc->valid_from > $endDate) continue;
        if ($lc->valid_to !== null && $lc->valid_to < $startDate) continue;
        if ($matched === null
            || ((int)$lc->status === 1 && (int)$matched->status !== 1)
            || (int)$lc->status === (int)$matched->status) {
            $matched = $lc;
        }
    }
    return $matched;
}

/**
 * Normal Management Report V2: rent received in this month from an incoming
 * tenant whose contract starts after the month (paid before moving in). It is
 * collection of the month the money came in (user, 03/10/2026), shown as an
 * extra row "Tenant (from dd/mm/yyyy)" with no rent or income for this month.
 * A tenant who already holds the unit in this month is skipped: their advance is
 * in their own row (receipts are matched by unit and tenant). Legal cases are left
 * out, as in the rest of the report. Used by both the stream builder and Generate.
 */
private function nmrIncomingTenantRows($buildingId, $startDate, $endDate)
{
    $rows = DB::select("
        WITH building_units AS (
            SELECT u.id, u.unit_no, ut.unit_types_name AS unit_type
            FROM units u LEFT JOIN unit_types ut ON ut.id = u.unit_type_id
            WHERE u.building_id = ? AND u.unit_status = 1
        )
        SELECT bu.id AS unit_id, up.id AS contract_id, bu.unit_no, bu.unit_type, t.tenant_name,
               up.tenant_contract_start_date AS contract_start, up.tenant_contract_valid_to_date AS contract_end,
               MAX(rg.receipts_generation_eff_to) AS rent_recd_upto,
               SUM(rg.receipts_generation_amt) AS collection_amount,
               SUM(CASE WHEN rg.receipts_generation_paid_to_landlord THEN rg.receipts_generation_amt ELSE 0 END) AS direct_deposit_amount
        FROM tenant_contracts up
        JOIN building_units bu ON bu.id = up.unit_id
        JOIN tenant t ON t.id = up.tenant_id
        JOIN receipts_generation rg ON rg.tenant_contract_id = up.id
        WHERE up.tenant_contract_start_date > ?::date
          AND (up.tenant_contract_status = 1 OR up.work_flow_processes_code = 108)
          AND rg.receipts_generation_status != 2 AND rg.deleted_at IS NULL
          AND rg.receipts_generation_eff_from IS NOT NULL
          AND DATE_TRUNC('month', rg.receipts_generation_receipt_date::date) = DATE_TRUNC('month', ?::date)
          AND NOT EXISTS (
              SELECT 1 FROM tenant_contracts cur
              LEFT JOIN (SELECT contract_id, MAX(termination_date) AS termination_date
                           FROM termination WHERE termination_date IS NOT NULL
                          GROUP BY contract_id) td ON td.contract_id = cur.id
              WHERE cur.unit_id = up.unit_id AND cur.tenant_id = up.tenant_id AND cur.id <> up.id
                AND cur.tenant_contract_start_date <= ?::date
                AND (COALESCE(td.termination_date, cur.tenant_contract_valid_to_date) >= ?::date
                     OR (td.termination_date IS NULL AND cur.tenant_contract_valid_to_date IS NULL))
          )
          AND NOT EXISTS (SELECT 1 FROM legal l WHERE l.unit_id = up.unit_id AND l.tenant_id = up.tenant_id)
          AND t.tenant_name NOT ILIKE '%-legal%' AND t.tenant_name NOT ILIKE '%-U.legal%'
        GROUP BY bu.id, up.id, bu.unit_no, bu.unit_type, t.tenant_name, up.tenant_contract_start_date, up.tenant_contract_valid_to_date
        ORDER BY bu.unit_no
    ", [$buildingId, $endDate, $startDate, $endDate, $startDate]);

    foreach ($rows as $r) {
        $r->tenant_name = $r->tenant_name . ' (from ' . date('d/m/Y', strtotime($r->contract_start)) . ')';
        $r->contract_termination_date = null;
        $r->paid_through = $r->rent_recd_upto;
        $r->rent_per_month = 0;
        $r->income_amount = 0;
        $r->outstanding_amount = 0;
        $r->occupied_at_month_start = 0;
        $r->is_legal = false;
        $r->is_incoming = true;
    }
    return $rows;
}

/**
 * Normal Management Report V2: municipal tax paid back by tenants who left early.
 * The landlord paid the tax for the whole contract, so the tenant's "Charges for
 * Municipal Tax" receipt is the landlord's collection in the month received
 * (user, 04/10/2026). One row per unit: "Add: Mun Tax F: <unit>". Penalties and
 * fines are not included; legal cases are left out, as in the rest of the report.
 */
private function nmrMunicipalTaxRows($buildingId, $startDate)
{
    $rows = DB::select("
        SELECT u.unit_no, SUM(rg.receipts_generation_amt) AS amount
        FROM receipts_generation rg
        JOIN tenant_contracts tc ON tc.id = rg.tenant_contract_id
        JOIN units u ON u.id = tc.unit_id AND u.building_id = ? AND u.unit_status = 1
        JOIN tenant t ON t.id = tc.tenant_id
        WHERE rg.receipts_generation_type = 1
          AND rg.receipts_generation_status != 2 AND rg.deleted_at IS NULL
          AND rg.receipts_generation_description ~* '^\s*charges for mun(i)?cipal tax'
          AND rg.receipts_generation_description !~* 'penalty|fine'
          AND DATE_TRUNC('month', rg.receipts_generation_receipt_date::date) = DATE_TRUNC('month', ?::date)
          AND NOT EXISTS (SELECT 1 FROM legal l WHERE l.unit_id = tc.unit_id AND l.tenant_id = tc.tenant_id)
          AND t.tenant_name NOT ILIKE '%-legal%' AND t.tenant_name NOT ILIKE '%-U.legal%'
        GROUP BY u.unit_no
        HAVING SUM(rg.receipts_generation_amt) > 0
    ", [$buildingId, $startDate]);
    usort($rows, function ($a, $b) { return strnatcmp((string) $a->unit_no, (string) $b->unit_no); });
    foreach ($rows as $r) {
        $r->description = 'Add: Mun Tax F: ' . $r->unit_no;
        $r->amount = (float) $r->amount;
    }
    return $rows;
}

/** Adds the incoming-tenant rows to the month's units, in unit order. */
private function nmrWithIncomingTenants(array $units, $buildingId, $startDate, $endDate)
{
    $incoming = $this->nmrIncomingTenantRows($buildingId, $startDate, $endDate);
    if (!$incoming) {
        return $units;
    }
    $units = array_merge($units, $incoming);
    usort($units, function ($a, $b) {
        $cmp = strnatcmp((string) ($a->unit_no ?? ''), (string) ($b->unit_no ?? ''));
        // the unit's own row first, then the incoming tenant
        return $cmp !== 0 ? $cmp : ((int) !empty($a->is_incoming) - (int) !empty($b->is_incoming));
    });
    return $units;
}

/**
 * Builds the per-month data structure (units, old_outstanding, expenses,
 * occupancy, cleaning_charge, landlord_contract) for one building/year,
 * exactly as normalManagementReportV2Stream() computes it. Shared with
 * the Landlord Tax Invoice Report so both reuse the same figures.
 */
public function buildNormalManagementMonthData(\Modules\Masters\Entities\Building $building, int $year, array $monthsToPopulate): array
{
    $monthData = [];

    // ── Static per-building counts (queried once) ─────────────────────
    $totalUnits = DB::table('units')
        ->where('building_id', $building->id)->where('unit_status', 1)->count();

    $totalResidentialUnits = DB::table('units as u')
        ->join('unit_types as ut', 'ut.id', '=', 'u.unit_type_id')
        ->where('u.building_id', $building->id)->where('u.unit_status', 1)
        ->whereRaw("(ut.unit_types_name ILIKE '%residential%' OR ut.unit_types_name ILIKE '%apart%' OR ut.unit_types_name ILIKE '%flat%' OR ut.unit_types_name ILIKE '%villa%' OR ut.unit_types_name ILIKE '%BR%' OR ut.unit_types_name ILIKE '%studio%' OR ut.unit_types_name = 'PH')")
        ->count();

    $totalCommercialUnits = DB::table('units as u')
        ->join('unit_types as ut', 'ut.id', '=', 'u.unit_type_id')
        ->where('u.building_id', $building->id)->where('u.unit_status', 1)
        ->whereRaw("(ut.unit_types_name ILIKE '%commercial%' OR ut.unit_types_name ILIKE '%shop%' OR ut.unit_types_name ILIKE '%office%' OR ut.unit_types_name ILIKE '%showroom%' OR ut.unit_types_name ILIKE '%warehouse%')")
        ->count();

    // ── Batch expense data for the entire year ────────────────────────
    $expenseRows = DB::select("
        SELECT month, expense_name, inhouse, acc_code, before_cutover, old_amc_vendor, SUM(expense_amount) AS expense_amount
        FROM (
            SELECT EXTRACT(MONTH FROM mi.maintenance_invoice_date)::int AS month,
                   eh.expense_name, (mid.service_report_id IS NOT NULL) AS inhouse, ac.acc_code_val AS acc_code,
                   (mi.maintenance_invoice_date < '" . NormalManagementConsolidateSheet::AMC_CODES_FROM . "') AS before_cutover,
                   (mi.vendor_id IN (" . NormalManagementConsolidateSheet::oldAmcVendorList() . ")) AS old_amc_vendor, CAST(mid.debit_amt AS NUMERIC) AS expense_amount
            FROM maintenance_invoice_details mid
            JOIN maintenance_invoices mi ON mi.id = mid.maintenance_invoice_id
            JOIN acc_codes ac ON ac.id = mid.ac_codes_id
            JOIN expense_head eh ON eh.acc_codes_id = ac.id
            WHERE mid.building_id = ? AND EXTRACT(YEAR FROM mi.maintenance_invoice_date) = ?
              AND mi.maintenance_invoice_status != 2 AND mi.deleted_at IS NULL
            UNION ALL
            SELECT EXTRACT(MONTH FROM gl.doc_date)::int AS month,
                   eh.expense_name, FALSE AS inhouse, ac.acc_code_val AS acc_code,
                   (gl.doc_date < '" . NormalManagementConsolidateSheet::AMC_CODES_FROM . "') AS before_cutover,
                   FALSE AS old_amc_vendor, CAST(gld.debit_amt AS NUMERIC) AS expense_amount
            FROM general_ledger_dim gld
            JOIN general_ledgers gl ON gl.id = gld.general_ledger_id
            JOIN acc_codes ac ON ac.id = gld.account_id
            JOIN expense_head eh ON eh.acc_codes_id = ac.id
            WHERE gld.building_id = ? AND EXTRACT(YEAR FROM gl.doc_date) = ?
              AND gl.general_ledger_status != 2 AND gl.deleted_at IS NULL
        ) src
        GROUP BY month, expense_name, inhouse, acc_code, before_cutover, old_amc_vendor ORDER BY month, expense_name
    ", [$building->id, $year, $building->id, $year]);

    $expensesByMonth = [];
    foreach ($expenseRows as $eRow) {
        $em = (int) $eRow->month;
        if (!isset($expensesByMonth[$em])) $expensesByMonth[$em] = [];
        $expensesByMonth[$em][] = $eRow;
    }

    // ── Landlord contracts of the building (cleaning charge, management fee, ...) ─
    $landlordContractRows = $this->nmrLandlordContracts($building->id);

    // ── Batch occupancy for all months ────────────────────────────────
    $yearStart = $year . '-01-01';
    $yearEnd   = $year . '-12-01';
    $occupiedRows = DB::select("
        SELECT EXTRACT(MONTH FROM (gs.m + interval '1 month - 1 day'))::int AS month,
            COUNT(DISTINCT CASE WHEN ut.unit_types_name ILIKE '%residential%' OR ut.unit_types_name ILIKE '%apart%'
                OR ut.unit_types_name ILIKE '%flat%' OR ut.unit_types_name ILIKE '%villa%'
                OR ut.unit_types_name ILIKE '%BR%' OR ut.unit_types_name ILIKE '%studio%'
                OR ut.unit_types_name = 'PH' THEN u.id END) AS occupied_residential,
            COUNT(DISTINCT CASE WHEN ut.unit_types_name ILIKE '%commercial%' OR ut.unit_types_name ILIKE '%shop%'
                OR ut.unit_types_name ILIKE '%office%' OR ut.unit_types_name ILIKE '%showroom%'
                OR ut.unit_types_name ILIKE '%warehouse%' THEN u.id END) AS occupied_commercial
        FROM generate_series(?::date, ?::date, '1 month') AS gs(m)
        LEFT JOIN tenant_contracts tc ON tc.tenant_contract_status != 2
            AND tc.tenant_contract_start_date <= (gs.m + interval '1 month - 1 day')::date
            AND (tc.tenant_contract_valid_to_date >= (gs.m + interval '1 month - 1 day')::date OR tc.tenant_contract_valid_to_date IS NULL)
        LEFT JOIN units u ON u.id = tc.unit_id AND u.building_id = ? AND u.unit_status = 1
        LEFT JOIN unit_types ut ON ut.id = u.unit_type_id AND u.id IS NOT NULL
        GROUP BY gs.m ORDER BY gs.m
    ", [$yearStart, $yearEnd, $building->id]);

    $occupiedByMonth = [];
    foreach ($occupiedRows as $oRow) {
        $occupiedByMonth[(int) $oRow->month] = [
            'occupied_residential' => (int) $oRow->occupied_residential,
            'occupied_commercial'  => (int) $oRow->occupied_commercial,
        ];
    }

    $newLeasedRows = DB::select("
        SELECT EXTRACT(MONTH FROM tc.tenant_contract_start_date)::int AS month,
            COUNT(DISTINCT CASE WHEN ut.unit_types_name ILIKE '%residential%' OR ut.unit_types_name ILIKE '%apart%'
                OR ut.unit_types_name ILIKE '%flat%' OR ut.unit_types_name ILIKE '%villa%'
                OR ut.unit_types_name ILIKE '%BR%' OR ut.unit_types_name ILIKE '%studio%'
                OR ut.unit_types_name = 'PH' THEN u.id END) AS new_leased_residential,
            COUNT(DISTINCT CASE WHEN ut.unit_types_name ILIKE '%commercial%' OR ut.unit_types_name ILIKE '%shop%'
                OR ut.unit_types_name ILIKE '%office%' OR ut.unit_types_name ILIKE '%showroom%'
                OR ut.unit_types_name ILIKE '%warehouse%' THEN u.id END) AS new_leased_commercial
        FROM tenant_contracts tc
        JOIN units u ON u.id = tc.unit_id AND u.building_id = ? AND u.unit_status = 1
        JOIN unit_types ut ON ut.id = u.unit_type_id
        WHERE tc.tenant_contract_status != 2 AND EXTRACT(YEAR FROM tc.tenant_contract_start_date) = ?
        GROUP BY month ORDER BY month
    ", [$building->id, $year]);

    $newLeasedByMonth = [];
    foreach ($newLeasedRows as $nlRow) {
        $newLeasedByMonth[(int) $nlRow->month] = [
            'new_leased_residential' => (int) $nlRow->new_leased_residential,
            'new_leased_commercial'  => (int) $nlRow->new_leased_commercial,
        ];
    }

    // ── Batch renewal/new-lease counts + new-lease contract value sum for the year ──
    // A tenant contract is a renewal when tenant_contract_old_no is populated
    // (it references the prior contract it renews), and a genuine new lease
    // when it is null/empty. Used to compute the Renewal Fee and New Leasing
    // Fee components below. The percentage New Leasing Fee is charged on the
    // full contract value (rent x contract months), which is stored as varchar
    // in tenant_contract_value - strip any formatting, and fall back to
    // rent x duration when it is empty.
    $renewalNewLeaseRows = DB::select("
        SELECT EXTRACT(MONTH FROM tc.tenant_contract_start_date)::int AS month,
            COUNT(DISTINCT CASE WHEN tc.tenant_contract_old_no IS NOT NULL AND tc.tenant_contract_old_no != '' THEN tc.id END) AS renewal_count,
            COUNT(DISTINCT CASE WHEN tc.tenant_contract_old_no IS NULL OR tc.tenant_contract_old_no = '' THEN tc.id END) AS new_lease_count,
            SUM(CASE WHEN tc.tenant_contract_old_no IS NULL OR tc.tenant_contract_old_no = '' THEN COALESCE(
                NULLIF(regexp_replace(tc.tenant_contract_value, '[^0-9.]', '', 'g'), '')::numeric,
                tc.tenant_contract_rent * COALESCE(tc.tenant_contract_duration, 12)
            ) ELSE 0 END) AS new_lease_value_sum
        FROM tenant_contracts tc
        JOIN units u ON u.id = tc.unit_id AND u.building_id = ? AND u.unit_status = 1
        WHERE tc.tenant_contract_status != 2 AND EXTRACT(YEAR FROM tc.tenant_contract_start_date) = ?
        GROUP BY month ORDER BY month
    ", [$building->id, $year]);

    $renewalNewLeaseByMonth = [];
    foreach ($renewalNewLeaseRows as $rlRow) {
        $renewalNewLeaseByMonth[(int) $rlRow->month] = [
            'renewal_count'       => (int) $rlRow->renewal_count,
            'new_lease_count'     => (int) $rlRow->new_lease_count,
            'new_lease_value_sum' => (float) $rlRow->new_lease_value_sum,
        ];
    }

    // ── Legal contract ID lookup (contract-level, not unit-level) ────────────
    // Primary: legal.tenant_contract_id when the building has entries in the legal table.
    // Fallback: tenant name patterns for buildings with no legal table entries.
    // This ensures only the SPECIFIC contract flagged as legal is marked red,
    // not a later active renewal contract for the same tenant.
    $hasLegalTableEntries = DB::table('legal as l')
        ->join('units as u', 'u.id', '=', 'l.unit_id')
        ->where('u.building_id', $building->id)
        // a case open at some time in the report year (legal_is_closed = 2 means "lawyer accepted", not closed)
        ->where('l.created_at', '<=', $year . '-12-31 23:59:59')
        ->where(function ($q) use ($year) { $q->whereNull('l.closed_at')->orWhere('l.closed_at', '>=', $year . '-01-01'); })
        ->whereNotNull('l.tenant_contract_id')
        ->exists();

    if ($hasLegalTableEntries) {
        $legalRows = DB::select("
            SELECT DISTINCT l.tenant_contract_id
            FROM legal l
            JOIN units u ON u.id = l.unit_id
            WHERE u.building_id = ? AND l.created_at <= ? AND (l.closed_at IS NULL OR l.closed_at >= ?)
              AND l.tenant_contract_id IS NOT NULL
        ", [$building->id, $year . '-12-31 23:59:59', $year . '-01-01']);
    } else {
        $legalRows = DB::select("
            SELECT DISTINCT tc.id AS tenant_contract_id
            FROM tenant_contracts tc
            JOIN tenant t ON t.id = tc.tenant_id
            JOIN units u ON u.id = tc.unit_id
            WHERE u.building_id = ? AND u.unit_status = 1
              AND (t.tenant_name ILIKE '%-legal%' OR t.tenant_name ILIKE '%-U.legal%')
        ", [$building->id]);
    }
    $legalContractIds = [];
    foreach ($legalRows as $lr) {
        $legalContractIds[$lr->tenant_contract_id] = true;
    }

    // ── Per-month loop ────────────────────────────────────────────────
    foreach (range(1, 12) as $m) {
        $startDate = date('Y-m-d', mktime(0, 0, 0, $m, 1, $year));
        $endDate   = date('Y-m-t', mktime(0, 0, 0, $m, 1, $year));

        if (in_array($m, $monthsToPopulate)) {
            // Active unit data (CTE-based)
            $units = DB::select("
                WITH building_units AS (
                    SELECT u.id, u.unit_no, ut.unit_types_name AS unit_type
                    FROM units u LEFT JOIN unit_types ut ON ut.id = u.unit_type_id
                    WHERE u.building_id = ? AND u.unit_status = 1
                ),
                active_contracts AS (
                    SELECT DISTINCT ON (tc.unit_id)
                        tc.id, tc.unit_id, tc.tenant_id, tc.tenant_contract_rent,
                        tc.tenant_contract_start_date, tc.tenant_contract_valid_to_date,
                        td.termination_date AS contract_termination_date
                    FROM tenant_contracts tc JOIN building_units bu ON bu.id = tc.unit_id
                    LEFT JOIN (
                        SELECT contract_id, MAX(termination_date) AS termination_date
                        FROM termination
                        WHERE termination_date IS NOT NULL
                        GROUP BY contract_id
                    ) td ON td.contract_id = tc.id
                    WHERE tc.tenant_contract_start_date <= ?::date
                      AND (
                          (tc.tenant_contract_status = 1
                           AND (tc.tenant_contract_valid_to_date >= ?::date OR tc.tenant_contract_valid_to_date IS NULL))
                          OR
                          (tc.tenant_contract_status = 0
                           AND COALESCE(td.termination_date, tc.tenant_contract_valid_to_date) >= ?::date)
                      )
                    ORDER BY tc.unit_id, tc.tenant_contract_status DESC, tc.tenant_contract_start_date DESC
                ),
                all_receipts AS (
                    SELECT tc_r.unit_id, tc_r.tenant_id,
                           rg.receipts_generation_eff_from, rg.receipts_generation_eff_to,
                           rg.receipts_generation_receipt_date, rg.receipts_generation_amt, rg.receipts_generation_paid_to_landlord
                    FROM receipts_generation rg
                    JOIN tenant_contracts tc_r ON tc_r.id = rg.tenant_contract_id
                    JOIN building_units bu ON bu.id = tc_r.unit_id
                    WHERE rg.receipts_generation_status != 2 AND rg.deleted_at IS NULL
                      AND rg.receipts_generation_receipt_date::date <= ?::date
                ),
                rent_recd AS (
                    SELECT DISTINCT ON (unit_id, tenant_id)
                        unit_id, tenant_id, receipts_generation_eff_to AS rent_recd_upto
                    FROM all_receipts WHERE receipts_generation_eff_to::date <= ?::date
                    ORDER BY unit_id, tenant_id, receipts_generation_eff_to DESC NULLS LAST
                ),
                paid_thru AS (
                    SELECT DISTINCT ON (unit_id, tenant_id)
                        unit_id, tenant_id, receipts_generation_eff_to AS paid_through
                    FROM all_receipts
                    WHERE receipts_generation_eff_from IS NOT NULL AND receipts_generation_eff_from::date <= ?::date
                    ORDER BY unit_id, tenant_id, receipts_generation_eff_from DESC NULLS LAST
                ),
                monthly_col AS (
                    SELECT unit_id, tenant_id, SUM(receipts_generation_amt) AS collection_amount, SUM(CASE WHEN receipts_generation_paid_to_landlord THEN receipts_generation_amt ELSE 0 END) AS direct_deposit_amount
                    FROM all_receipts
                    WHERE receipts_generation_eff_from IS NOT NULL
                      AND DATE_TRUNC('month', receipts_generation_receipt_date::date) = DATE_TRUNC('month', ?::date)
                    GROUP BY unit_id, tenant_id
                ),
                occ_at_start AS (
                    -- tenant already in the unit on the 1st: a contract of the same tenant running
                    -- that day, even if it has ended since (a renewal is not a new occupancy, user 03/10/2026)
                    SELECT DISTINCT tc_oas.unit_id, tc_oas.tenant_id
                    FROM tenant_contracts tc_oas JOIN building_units bu ON bu.id = tc_oas.unit_id
                    LEFT JOIN (SELECT contract_id, MAX(termination_date) AS termination_date
                                 FROM termination WHERE termination_date IS NOT NULL
                                GROUP BY contract_id) td_oas ON td_oas.contract_id = tc_oas.id
                    WHERE (tc_oas.tenant_contract_status = 1 OR tc_oas.work_flow_processes_code = 108)
                      AND tc_oas.tenant_contract_start_date <= ?::date
                      AND (COALESCE(td_oas.termination_date, tc_oas.tenant_contract_valid_to_date) >= ?::date
                           OR (td_oas.termination_date IS NULL AND tc_oas.tenant_contract_valid_to_date IS NULL))
                )
                SELECT bu.id AS unit_id, ac.id AS contract_id, bu.unit_no, bu.unit_type,
                    COALESCE(t.tenant_name, 'VACANT') AS tenant_name,
                    ac.tenant_contract_start_date AS contract_start,
                    ac.tenant_contract_valid_to_date AS contract_end,
                    ac.contract_termination_date,
                    rr.rent_recd_upto, pt.paid_through,
                    COALESCE(ac.tenant_contract_rent, 0) AS rent_per_month,
                    CASE WHEN ac.id IS NOT NULL THEN COALESCE(mc.collection_amount, 0) ELSE 0 END AS collection_amount, CASE WHEN ac.id IS NOT NULL THEN COALESCE(mc.direct_deposit_amount, 0) ELSE 0 END AS direct_deposit_amount,
                    COALESCE(ac.tenant_contract_rent, 0) AS income_amount,
                    0 AS outstanding_amount,
                    CASE WHEN os.unit_id IS NOT NULL THEN 1 ELSE 0 END AS occupied_at_month_start
                FROM building_units bu
                LEFT JOIN active_contracts ac ON ac.unit_id = bu.id
                LEFT JOIN tenant t ON t.id = ac.tenant_id
                LEFT JOIN rent_recd rr ON rr.unit_id = bu.id AND rr.tenant_id = ac.tenant_id
                LEFT JOIN paid_thru pt ON pt.unit_id = bu.id AND pt.tenant_id = ac.tenant_id
                LEFT JOIN monthly_col mc ON mc.unit_id = bu.id AND mc.tenant_id = ac.tenant_id
                LEFT JOIN occ_at_start os ON os.unit_id = bu.id AND os.tenant_id = ac.tenant_id
                ORDER BY bu.unit_no
            ", [$building->id, $endDate, $startDate, $startDate, $endDate, $endDate, $endDate, $startDate, $startDate, $startDate]);

            foreach ($units as &$unit) {
                $rent  = (float) ($unit->rent_per_month ?? 0);
                $effTo = !empty($unit->paid_through) ? $unit->paid_through : null;
                if ($rent > 0 && !empty($unit->contract_start)) {
                    $contractStartTs = strtotime($unit->contract_start);
                    $isNewOccupancy  = empty($unit->occupied_at_month_start);
                    if ($contractStartTs > strtotime($startDate) && $contractStartTs <= strtotime($endDate) && $isNewOccupancy) {
                        $startDay   = (int) date('j', $contractStartTs);
                        $startDay30 = ($startDay >= (int) date('t', $contractStartTs)) ? 30 : min($startDay, 30);
                        $proratedDays = 30 - $startDay30 + 1;
                        $rent = round($rent * $proratedDays / 30, 2);
                        $unit->rent_per_month = $rent;
                        $unit->income_amount  = $rent;
                    }
                }
                // Prorate rent/income for contracts terminated mid-month.
                // Outstanding = max(0, pro_rated_income - collection) — no rollover for terminated tenants.
                if ($rent > 0 && !empty($unit->contract_termination_date)) {
                    $terminationTs = strtotime($unit->contract_termination_date);
                    $startDateTs   = strtotime($startDate);
                    $endDateTs     = strtotime($endDate);
                    if ($terminationTs >= $startDateTs && $terminationTs < $endDateTs) {
                        $termDay    = (int) date('j', $terminationTs);
                        $termDay30  = ($termDay >= (int) date('t', $terminationTs)) ? 30 : min($termDay, 30);
                        $rent = round($rent * $termDay30 / 30, 2);
                        $unit->rent_per_month = $rent;
                        $unit->income_amount  = $rent;
                        $unit->outstanding_amount = max(0, round($rent - (float) ($unit->collection_amount ?? 0), 2));
                        continue;
                    }
                }
                if ($rent <= 0) { $unit->outstanding_amount = 0; continue; }
                if (empty($effTo)) { $unit->outstanding_amount = $rent; continue; }
                $effToTs   = strtotime($effTo);
                $endDateTs = strtotime($endDate);
                if ($effToTs >= $endDateTs) { $unit->outstanding_amount = 0; continue; }
                $nextDayTs     = $effToTs + 86400;
                $nextPeriodEnd = date('Y-m-t', mktime(0, 0, 0, (int) date('n', $nextDayTs), 1, (int) date('Y', $nextDayTs)));
                $ceilingDate   = (strtotime($nextPeriodEnd) > $endDateTs) ? $nextPeriodEnd : $endDate;
                $ceilingTs     = strtotime($ceilingDate);
                if ($effToTs >= $ceilingTs) { $unit->outstanding_amount = 0; continue; }
                $eY = (int) date('Y', $effToTs); $eM = (int) date('n', $effToTs); $eD = (int) date('j', $effToTs);
                $eD30 = ($eD >= (int) date('t', $effToTs)) ? 30 : min($eD, 30);
                $cY = (int) date('Y', $ceilingTs); $cM = (int) date('n', $ceilingTs); $cD = (int) date('j', $ceilingTs);
                $cD30 = ($cD >= (int) date('t', $ceilingTs)) ? 30 : min($cD, 30);
                $days = ($cY - $eY) * 360 + ($cM - $eM) * 30 + ($cD30 - $eD30);
                $unit->outstanding_amount = $days > 0 ? round($days * $rent / 30, 2) : 0;
            }
            unset($unit);

            // Old outstanding (CTE-based)
            $oldOutstanding = DB::select("
                WITH building_units AS (
                    SELECT u.id, u.unit_no, ut.unit_types_name AS unit_type
                    FROM units u LEFT JOIN unit_types ut ON ut.id = u.unit_type_id
                    WHERE u.building_id = ? AND u.unit_status = 1
                ),
                termination_dates AS (
                    SELECT contract_id, MAX(termination_date) AS termination_date
                    FROM termination
                    WHERE termination_date IS NOT NULL
                    GROUP BY contract_id
                ),
                expired_contracts AS (
                    SELECT DISTINCT ON (tc.unit_id, tc.tenant_id)
                        tc.id, tc.unit_id, tc.tenant_id, tc.tenant_contract_rent,
                        tc.tenant_contract_start_date, tc.tenant_contract_valid_to_date,
                        COALESCE(td.termination_date, tc.tenant_contract_valid_to_date) AS effective_end_date
                    FROM tenant_contracts tc JOIN building_units bu ON bu.id = tc.unit_id
                    LEFT JOIN termination_dates td ON td.contract_id = tc.id
                    WHERE tc.tenant_contract_valid_to_date IS NOT NULL
                      AND COALESCE(td.termination_date, tc.tenant_contract_valid_to_date) < ?::date
                    ORDER BY tc.unit_id, tc.tenant_id, COALESCE(td.termination_date, tc.tenant_contract_valid_to_date) DESC NULLS LAST
                ),
                old_receipts AS (
                    SELECT tc_r.unit_id, tc_r.tenant_id,
                           rg.receipts_generation_eff_from, rg.receipts_generation_eff_to,
                           rg.receipts_generation_receipt_date, rg.receipts_generation_amt, rg.receipts_generation_paid_to_landlord
                    FROM receipts_generation rg
                    JOIN tenant_contracts tc_r ON tc_r.id = rg.tenant_contract_id
                    JOIN building_units bu ON bu.id = tc_r.unit_id
                    LEFT JOIN termination_dates td ON td.contract_id = tc_r.id
                    WHERE tc_r.tenant_contract_valid_to_date IS NOT NULL
                      AND COALESCE(td.termination_date, tc_r.tenant_contract_valid_to_date) < ?::date
                      AND rg.receipts_generation_status != 2 AND rg.deleted_at IS NULL
                      AND rg.receipts_generation_receipt_date::date <= ?::date
                ),
                rent_recd_old AS (
                    SELECT DISTINCT ON (unit_id, tenant_id)
                        unit_id, tenant_id, receipts_generation_eff_to AS rent_recd_upto
                    FROM old_receipts WHERE receipts_generation_eff_from::date <= ?::date
                    ORDER BY unit_id, tenant_id, receipts_generation_eff_from DESC NULLS LAST
                ),
                paid_thru_old AS (
                    SELECT DISTINCT ON (unit_id, tenant_id)
                        unit_id, tenant_id, receipts_generation_eff_to AS paid_through
                    FROM old_receipts WHERE receipts_generation_eff_from::date <= ?::date
                    ORDER BY unit_id, tenant_id, receipts_generation_eff_from DESC NULLS LAST
                ),
                monthly_col_old AS (
                    SELECT unit_id, tenant_id, SUM(receipts_generation_amt) AS collection_amount, SUM(CASE WHEN receipts_generation_paid_to_landlord THEN receipts_generation_amt ELSE 0 END) AS direct_deposit_amount
                    FROM old_receipts
                    WHERE receipts_generation_eff_from IS NOT NULL
                      AND DATE_TRUNC('month', receipts_generation_receipt_date::date) = DATE_TRUNC('month', ?::date)
                    GROUP BY unit_id, tenant_id
                )
                SELECT bu.unit_no, bu.unit_type, t.tenant_name,
                    ec.tenant_contract_start_date AS contract_start,
                    ec.effective_end_date AS contract_end,
                    rr.rent_recd_upto, pt.paid_through,
                    COALESCE(ec.tenant_contract_rent, 0) AS rent_per_month,
                    COALESCE(mc.collection_amount, 0) AS collection_amount, COALESCE(mc.direct_deposit_amount, 0) AS direct_deposit_amount,
                    0 AS income_amount, 0 AS outstanding_amount
                FROM building_units bu
                JOIN expired_contracts ec ON ec.unit_id = bu.id
                JOIN tenant t ON t.id = ec.tenant_id
                LEFT JOIN rent_recd_old rr ON rr.unit_id = bu.id AND rr.tenant_id = ec.tenant_id
                LEFT JOIN paid_thru_old pt ON pt.unit_id = bu.id AND pt.tenant_id = ec.tenant_id
                LEFT JOIN monthly_col_old mc ON mc.unit_id = bu.id AND mc.tenant_id = ec.tenant_id
                -- still in the unit: termination date ends a contract early (as for the unit rows)
                WHERE NOT EXISTS (
                    SELECT 1 FROM tenant_contracts tc2
                    LEFT JOIN termination_dates td2 ON td2.contract_id = tc2.id
                    WHERE tc2.unit_id = bu.id AND tc2.tenant_id = ec.tenant_id
                      AND tc2.tenant_contract_start_date <= ?::date
                      AND (COALESCE(td2.termination_date, tc2.tenant_contract_valid_to_date) >= ?::date
                           OR (td2.termination_date IS NULL AND tc2.tenant_contract_valid_to_date IS NULL))
                )
                -- legal cases are not part of this report at any stage, settlements included (user, 03/10/2026)
                AND NOT EXISTS (
                    SELECT 1 FROM legal l
                    WHERE l.unit_id = bu.id AND l.tenant_id = ec.tenant_id
                )
                AND t.tenant_name NOT ILIKE '%-legal%' AND t.tenant_name NOT ILIKE '%-U.legal%'
                ORDER BY bu.unit_no
            ", [$building->id, $startDate, $startDate, $endDate, $endDate, $endDate, $startDate, $endDate, $startDate]);

            foreach ($oldOutstanding as &$unit) {
                $rent = (float) ($unit->rent_per_month ?? 0);
                $effTo = $unit->paid_through ?? null;
                $contractEnd = $unit->contract_end ?? null;
                $contractStart = $unit->contract_start ?? null;
                if ($rent <= 0) { $unit->outstanding_amount = 0; continue; }
                if (!empty($effTo) && !empty($contractEnd) && strtotime($effTo) > strtotime($contractEnd)) $effTo = $contractEnd;
                if (empty($effTo) && !empty($contractStart)) $effTo = date('Y-m-d', strtotime($contractStart) - 86400);
                $ceilingDate = !empty($contractEnd) ? $contractEnd : $endDate;
                if (empty($effTo)) { $unit->outstanding_amount = 0; continue; }
                $effToTs = strtotime($effTo); $cTs = strtotime($ceilingDate);
                if ($effToTs >= $cTs) { $unit->outstanding_amount = 0; continue; }
                $eY = (int) date('Y', $effToTs); $eM = (int) date('n', $effToTs); $eD = (int) date('j', $effToTs);
                $eD30 = ($eD >= (int) date('t', $effToTs)) ? 30 : min($eD, 30);
                $cY = (int) date('Y', $cTs); $cM = (int) date('n', $cTs); $cD = (int) date('j', $cTs);
                $cD30 = ($cD >= (int) date('t', $cTs)) ? 30 : min($cD, 30);
                $days = ($cY - $eY) * 360 + ($cM - $eM) * 30 + ($cD30 - $eD30);
                $unit->outstanding_amount = $days > 0 ? round($days * $rent / 30, 2) : 0;
            }
            unset($unit);

            $oldOutstanding = array_values(array_filter($oldOutstanding, function ($u) {
                return $u->outstanding_amount > 0 || (float) ($u->collection_amount ?? 0) > 0;
            }));

            // Mark legal tenants in main units array (contract-level check:
            // only the specific contract in legal is marked red, not a later renewal)
            foreach ($units as &$unit) {
                $unit->is_legal = !empty($unit->contract_id) && isset($legalContractIds[$unit->contract_id]);
            }
            unset($unit);

            // Legal tenants are not shown in this report (user, 03/10/2026): the separate
            // "legal tenant with an expired contract" rows were removed.
            // Rent paid before an incoming tenant's contract starts: collection of this month (user, 03/10/2026)
            $units = $this->nmrWithIncomingTenants($units, $building->id, $startDate, $endDate);
            $munTax = $this->nmrMunicipalTaxRows($building->id, $startDate);

            $expenses  = $expensesByMonth[$m] ?? [];
            $occ       = $occupiedByMonth[$m]  ?? ['occupied_residential' => 0, 'occupied_commercial' => 0];
            $newLeased = $newLeasedByMonth[$m]  ?? ['new_leased_residential' => 0, 'new_leased_commercial' => 0];
            $occupancy = [
                'total_units'            => $totalUnits,
                'new_leased_residential' => $newLeased['new_leased_residential'],
                'new_leased_commercial'  => $newLeased['new_leased_commercial'],
                'occupied_residential'   => $occ['occupied_residential'],
                'occupied_commercial'    => $occ['occupied_commercial'],
                'vacant_residential'     => max(0, $totalResidentialUnits - $occ['occupied_residential']),
                'vacant_commercial'      => max(0, $totalCommercialUnits - $occ['occupied_commercial']),
                'evacuation_residential' => 0,
                'evacuation_commercial'  => 0,
            ];
            // Cleaning charge: the landlord contract valid for this month (prefer status=1 if
            // more than one overlaps; otherwise the latest matching valid_from).
            $matched = $this->nmrMatchLandlordContract($landlordContractRows, $startDate, $endDate);
            $cleaningCharge = $matched !== null ? (float) $matched->cleaning_charge : 0;

            // Facility Management Fee, Renewal Fee, New Leasing Fee — all
            // derived from the matched landlord contract, same date-range
            // matching as Cleaning Charges above.
            $facilityManagementFee = 0.0;
            $renewalFee = 0.0;
            $newLeasingFee = 0.0;
            if ($matched !== null) {
                $facilityManagementFee = (float) ($matched->facility_management_fee ?? 0);

                $rn = $renewalNewLeaseByMonth[$m] ?? ['renewal_count' => 0, 'new_lease_count' => 0, 'new_lease_value_sum' => 0];
                $renewalFee = $rn['renewal_count'] * (float) ($matched->renewal_fee ?? 0);

                $newLeasingFeeType = (int) ($matched->new_leasing_fee_type ?? 0);
                if ($newLeasingFeeType === 1) {
                    $newLeasingFee = round($rn['new_lease_value_sum'] * ((float) ($matched->new_leasing_fee ?? 0) / 100), 3);
                } elseif ($newLeasingFeeType === 2) {
                    $newLeasingFee = $rn['new_lease_count'] * (float) ($matched->new_leasing_fee ?? 0);
                }
            }
        } else {
            $units = []; $oldOutstanding = []; $expenses = []; $cleaningCharge = 0; $matched = null; $munTax = [];
            $facilityManagementFee = 0.0; $renewalFee = 0.0; $newLeasingFee = 0.0;
            $occupancy = ['total_units' => 0, 'new_leased_residential' => 0, 'new_leased_commercial' => 0,
                'occupied_residential' => 0, 'occupied_commercial' => 0, 'vacant_residential' => 0,
                'vacant_commercial' => 0, 'evacuation_residential' => 0, 'evacuation_commercial' => 0];
        }

        $monthData[$m] = [
            'units'                   => $units,
            'old_outstanding'         => $oldOutstanding ?? [],
            'expenses'                => $expenses,
            'occupancy'               => $occupancy,
            'cleaning_charge'         => $cleaningCharge,
            'landlord_contract'       => $matched,
            'building_management_id'  => (int) $building->management_id,
            'mun_tax'                 => $munTax ?? [],
            'facility_management_fee' => $facilityManagementFee,
            'renewal_fee'             => $renewalFee,
            'new_leasing_fee'         => $newLeasingFee,
        ];
    }

    return $monthData;
}

public function normalManagementReportV2Stream(Request $request)
{
    // ── Kill all output buffering (critical for Apache + Windows / Laragon) ──
    @ini_set('output_buffering', 'off');
    @ini_set('zlib.output_compression', false);
    while (ob_get_level()) @ob_end_clean();
    ob_implicit_flush(true);

    // ── SSE headers ───────────────────────────────────────────────────────
    header('Content-Type: text/event-stream');
    header('Cache-Control: no-cache, no-store');
    header('X-Accel-Buffering: no');   // nginx
    header('Content-Encoding: none');  // disable Apache gzip
    header('Connection: keep-alive');

    session()->save(); // release PHP session file lock

    ini_set('memory_limit', '512M');
    set_time_limit(600);

    // Send padding comment on first flush to break Apache's initial buffer hold.
    // Apache buffers until ~4KB is received; the comment is stripped by the SSE spec.
    echo ': ' . str_repeat(' ', 4096) . "\n\n";
    flush();

    $send = function (array $data): void {
        echo 'data: ' . json_encode($data) . "\n\n";
        flush();
    };

    // ── Input ─────────────────────────────────────────────────────────────
    $buildingId       = $request->input('building_id', 'all');
    $month            = $request->input('month', 'all');
    $year             = (int) $request->input('year', date('Y'));
    // For the current year, only populate up to the last completed month.
    if ($month === 'all') {
        $currentYear  = (int)date('Y');
        $currentMonth = (int)date('n');
        if ($year === $currentYear) {
            $lastMonth = $currentMonth - 1;
            $monthsToPopulate = $lastMonth >= 1 ? range(1, $lastMonth) : [];
        } else {
            $monthsToPopulate = range(1, 12);
        }
    } else {
        $monthsToPopulate = [(int) $month];
    }

    if ($buildingId === 'all') {
        $buildings = Building::whereIn('id', self::$nmrV2BuildingIds)
            ->active()->orderBy('building_name')->get();
    } else {
        $buildings = Building::where('id', $buildingId)->get();
    }

    $totalBuildings = $buildings->count();
    $send(['pct' => 1, 'msg' => 'Preparing — ' . $totalBuildings . ' building' . ($totalBuildings !== 1 ? 's' : '') . ' to process']);

    $tempDir = storage_path('app/temp/normal_mgmt_' . uniqid());
    if (!file_exists($tempDir)) mkdir($tempDir, 0755, true);
    $files = [];

    foreach ($buildings as $idx => $building) {
        $pctNow = (int) round(1 + ($idx / $totalBuildings) * 88);
        $send(['pct' => $pctNow, 'msg' => 'Processing ' . $building->building_name . ' (' . ($idx + 1) . ' / ' . $totalBuildings . ')']);

        $monthData = $this->buildNormalManagementMonthData($building, $year, $monthsToPopulate);

        $safeName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $building->building_name);
        $fileName = $safeName . '_' . $year . '.xlsx';
        $filePath = $tempDir . '/' . $safeName . '/' . $fileName;
        if (!file_exists(dirname($filePath))) mkdir(dirname($filePath), 0755, true);

        $content = \Excel::raw(
            new NormalManagementV2Export($monthData, $year, $building->building_name, $month),
            \Maatwebsite\Excel\Excel::XLSX
        );
        file_put_contents($filePath, $content);
        $files[] = ['path' => $filePath, 'name' => $safeName . '/' . $fileName, 'safeName' => $safeName];

        $send(['pct' => (int) round(1 + (($idx + 1) / $totalBuildings) * 88), 'msg' => 'Done: ' . $building->building_name]);
    }

    // ── Package output ────────────────────────────────────────────────────
    if (count($files) === 1) {
        $finalPath = $files[0]['path'];
        $finalName = basename($finalPath);
    } else {
        $send(['pct' => 92, 'msg' => 'Creating ZIP archive…']);
        $zipFileName = 'Normal_Management_Report_' . $year . '.zip';
        $zipPath     = $tempDir . '/' . $zipFileName;
        $zip = new \ZipArchive();
        if ($zip->open($zipPath, \ZipArchive::CREATE) === true) {
            foreach ($files as $f) { $zip->addFile($f['path'], $f['name']); }
            $zip->close();
        }
        foreach ($files as $f) {
            if (file_exists($f['path'])) unlink($f['path']);
            $dir = dirname($f['path']);
            if (is_dir($dir) && count(scandir($dir)) === 2) rmdir($dir);
        }
        $finalPath = $zipPath;
        $finalName = $zipFileName;
    }

    // ── Store under a short-lived token (5 min) ───────────────────────────
    $token = uniqid('nmrd_', true);
    cache()->put('nmr_dl_' . $token, ['path' => $finalPath, 'name' => $finalName], now()->addMinutes(5));

    $send(['pct' => 100, 'msg' => 'Complete! Starting download…', 'done' => true, 'token' => $token]);
    exit;
}

public function normalManagementReportV2Download(string $token)
{
    $info = cache()->get('nmr_dl_' . $token);
    abort_if(!$info || !file_exists($info['path']), 404, 'File not found or expired.');
    return response()->download($info['path'], $info['name'])->deleteFileAfterSend(true);
}

/*
 *
 * Normal Management Report v2 ends
 *
 */


}
