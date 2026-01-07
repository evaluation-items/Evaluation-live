<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use App\Models\Department;
use App\Models\OdkUser;
use Illuminate\Support\Facades\Auth;
use DB;
use App\Couchdb\Couchdb;
use App\Models\Districts;
use App\Models\Convener;
use App\Models\GrFilesList;
use App\Models\NotificationFileList;
use App\Models\BrochureFileList;
use App\Models\PamphletFileList;
use App\Models\CenterStateFiles;
use App\Models\FinancialProgress;
use App\Models\Implementation;
use App\Models\Adviser;
use App\Models\Scheme;
use App\Models\Nodal;
use App\Models\Proposal;
use App\Models\Meetinglog;
use App\Models\User;
use App\Models\ODK_Project;
use App\Models\Teams;
use App\Models\SchemeSend;
use App\Models\Aftermeeting;
use URL;
use Session;
use Arr;
use Carbon\Carbon;
use App\Models\Eval_activity_status;
use App\Models\Eval_activity_log;
use App\Models\ActivityApproval;
use App\Models\ReportModule;
use App\Models\Eval_activity_status_dates;
use App\Models\Activitylog;
use App\Models\CommunicationTopics;
use App\Models\BranchRole;
use App\Models\Attachment;
use App\Models\Branch;
use App\Models\Stage;
use Illuminate\Support\Facades\Crypt;
use App\Http\ViewComposers\draftComposer;
use App\Models\Sdggoals;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;

class CSOCMOController extends Controller
{
    public $envirment;
    public function __construct(){
        $this->middleware('auth');
        $this->envirment = environmentCheck();
    }
    

    public function count_all_proposals($param) {   
        $dept_id = Auth::user()->dept_id;
    
        if ($param == "new") {
            $status_id = '25';
            if(Auth::check() && Auth::user()->role_manage == 2 && Auth::user()->role == 24 ){ //JD ROLE
                return SchemeSend::whereNotNull('scheme_send.team_member_dd')
                                    ->where('scheme_send.approved', 2)
                                    // ->whereIn('scheme_send.status_id', [25])
                                    // ->where('scheme_send.forward_btn_show', 1)
                                    // ->where('scheme_send.forward_id', 1)
                                    // ->where('scheme_send.approved', 0)
                                    ->orderByDesc('scheme_send.id')
                                    ->distinct()
                                    ->count();
            }else{ // DIR
                return SchemeSend::whereNotNull('scheme_send.team_member_dd')
                                                    ->where('scheme_send.approved', 3)
                                                    // ->whereIn('scheme_send.status_id', [25])
                                                    // ->where('scheme_send.forward_btn_show', 1)
                                                    // ->where('scheme_send.forward_id', 1)
                                                    // ->where('scheme_send.approved', 0)
                                                    ->orderByDesc('scheme_send.id')
                                                    ->distinct()
                                                    ->count();
            }
            // return  SchemeSend::select('scheme_send.*','proposals.scheme_name','proposals.scheme_overview','proposals.scheme_objective','proposals.sub_scheme','departments.dept_name')
            //                             ->leftjoin('itransaction.proposals','scheme_send.draft_id','=','proposals.draft_id')
            //                             ->leftjoin('imaster.departments','scheme_send.dept_id','departments.dept_id')
            //                             ->whereNotNull('scheme_send.team_member_dd')
            //                             ->where('scheme_send.approved', 0)
            //                             ->orderByDesc('scheme_send.id')
            //                             ->distinct()->count();
            // return SchemeSend::select('scheme_send.*','proposals.scheme_name','proposals.scheme_overview','proposals.scheme_objective','proposals.sub_scheme','departments.dept_name')
            //                             ->leftjoin('itransaction.proposals','scheme_send.draft_id','=','proposals.draft_id')
            //                             ->leftjoin('imaster.departments','scheme_send.dept_id','departments.dept_id')
            //                             ->whereNull('scheme_send.team_member_dd')
            //                             ->where('scheme_send.status_id',$status_id)
            //                             ->orWhere('scheme_send.status_id','23')
            //                             ->where('scheme_send.forward_btn_show','1')->where('scheme_send.forward_id','1')
            //                             ->orderBy('scheme_send.status_id','desc')->orderBy('scheme_send.id','desc')
            //                             ->distinct()
            //                             ->count();
        }  elseif ($param == "on_going") {
            //Ongoing 
            return  Stage::WhereNull('document')->count();

        }elseif ($param == "return") {
            //Return Proposal
           return SchemeSend::select('scheme_send.*','proposals.scheme_name','proposals.scheme_overview','proposals.scheme_objective','proposals.sub_scheme','departments.dept_name')
                                            ->leftjoin('itransaction.proposals','scheme_send.draft_id','=','proposals.draft_id')
                                            ->leftjoin('imaster.departments','scheme_send.dept_id','departments.dept_id')
                                            ->whereIn('scheme_send.status_id',['24','26','27','28'])
                                        // ->where('scheme_send.forward_btn_show','1')->where('scheme_send.forward_id','1')
                                            ->orderBy('scheme_send.status_id','desc')->orderBy('scheme_send.id','desc')
                                            ->count();
     
        }elseif ($param == "completed") {
           //Completed 
            return Stage::WhereNotNull('document')->count();
        }
        // Default return 0 if $param doesn't match any condition
        return 0;
    }

    
    public function index(Request $request) {
        $new_count = $this->count_all_proposals("new");
        $ongoing_count = $this->count_all_proposals("on_going");
        $return_count = $this->count_all_proposals("return");
        $completed_count = $this->count_all_proposals("completed");
        $act['userid'] = Auth::user()->id;
        $act['ip'] = $request->ip();
        $act['activity'] = 'DD Dashboard.';
        $act['officecode'] = Auth::user()->dept_id;
        $act['pagereferred'] = $request->url();
        Activitylog::insert($act);
        return view('dashboards.cso.index');
    }

     public function proposal_list($param) {
        $dept_id = Auth::user()->dept_id;
        $user_id = auth()->user()->role;
        $user_login = DB::table('users')->leftjoin('public.user_user_role_deptid','user_id','=','users.id')
                                        ->where('users.id','=',$user_id)
                                        ->select('users.name','users.id','users.role')
                                        ->get();
          
        $branch_list = Branch::orderBy('name','Asc')->get();


           if($param == "new"){
            //New Proposal
          
                $new_proposals = SchemeSend::select('scheme_send.*')
                                    // ->leftJoin('itransaction.proposals', 'scheme_send.draft_id', '=', 'proposals.draft_id')
                                    // ->leftJoin('public.users', 'scheme_send.user_id', '=', 'users.id')
                                    ->whereNull('scheme_send.team_member_dd')
                                    ->whereIn('scheme_send.status_id', [25])
                                    ->where('scheme_send.forward_btn_show', 1)
                                    ->where('scheme_send.forward_id', 1)
                                    ->distinct()
                                    ->get();
                
                
            return view('dashboards.cso.proposal.new_proposal',compact('new_proposals','branch_list'));
   
           }elseif ($param == "forward") {
            //Forwarded Proposal

            $the_status_id = '23';
            
            $theforwarded = SchemeSend::select('id','draft_id','status_id')->where('status_id',$the_status_id)->orderBy('id','desc')->get()->toArray();
            $forwarded_draft_ids = array();
            $statusid = 0;
            foreach($theforwarded as $kfor => $vfor) {
                $forwarded_draft_ids[] = $vfor['id'];
            }
           
            $proposals_forwarded = SchemeSend::leftjoin('itransaction.proposals','itransaction.scheme_send.draft_id','=','itransaction.proposals.draft_id')
                                                ->select('scheme_send.*','proposals.draft_id as prop_draft_id','proposals.dept_id as prop_dept_id','proposals.scheme_name','proposals.scheme_overview','proposals.scheme_objective','proposals.sub_scheme','proposals.status_id as prop_status_id','proposals.scheme_id as scheme_id')
                                                ->whereIn('scheme_send.id',$forwarded_draft_ids)
                                               // ->where('scheme_send.dept_id',$dept_id)
                                                ->where('scheme_send.status_id',$the_status_id)
                                                ->orderBy('scheme_send.status_id','asc')
                                                ->orderBy('scheme_send.id','desc')
                                                ->get();

            return view('dashboards.cso.proposal.forward_proposal',compact('proposals_forwarded'));

        }elseif ($param == "on_going") {
            //Ongoing 
            $ongoing_proposal = Stage::with(['schemeSend' => function ($q) {
                $q->whereNotNull('team_member_dd');
            }])->whereNull('document')->get();       
        
            return view('dashboards.cso.proposal.ongoing_proposal',compact('ongoing_proposal'));
   
   
           }elseif ($param == "return") {
            //Return
            $returned_proposals = SchemeSend::whereIn('scheme_send.status_id', [24, 26,27,28])
                                        ->where(function ($query) {
                                            $query->whereNotNull('scheme_send.status_id');
                                        })
                                        ->orderByDesc('scheme_send.id')
                                        ->distinct()
                                        ->get();

            return view('dashboards.cso.proposal.return_proposal',compact('returned_proposals'));
   
           }elseif ($param == "completed") {
               //Completed 
               $complted_proposal = Stage::WhereNotNull('document')->get();
              return view('dashboards.cso.proposal.completed_proposal',compact('complted_proposal'));

           }elseif ($param == "tranfered") {
            //Transfered 
              //   DB::enableQueryLog();
            $transfer_proposal = SchemeSend::whereNotNull('scheme_send.team_member_dd')
                                ->orderByDesc('scheme_send.id')
                                ->distinct()
                                ->get();
                //dd(DB::getQueryLog($transfer_proposal));
              //  dd($transfer_proposal->count());
            return view('dashboards.cso.proposal.transfer_proposal',compact('transfer_proposal','branch_list'));

        }
        
    }

    public function profile(){
        return view('dashboards.cso.profile');
    }
    public function updateInfo(Request $request){
        $validator = \Validator::make($request->all(),[
            'name'=>'required',
            'email'=> 'required|email|unique:users,email,'.Auth::user()->id,
           // 'favoritecolor'=>'required',
        ]);

        if(!$validator->passes()){
            return response()->json(['status'=>0,'error'=>$validator->errors()->toArray()]);
        }else{
             $query = User::find(Auth::user()->id)->update([
                  'name'=>$request->name,
                  'email'=>$request->email,
                 // 'favoriteColor'=>$request->favoritecolor,
                  'phone'=>$request->phone
             ]);

             if(!$query){
                 return response()->json(['status'=>0,'msg'=>'Something went wrong.']);
             }else{
                 return response()->json(['status'=>1,'msg'=>'Your profile info has been update successfuly.']);
             }
        }
   }

    public function updatePicture(Request $request){
        $path = 'users/images/';
        $file = $request->file('admin_image');
        $new_name = 'UIMG_'.date('Ymd').uniqid().'.jpg';

        //Upload new image
        $upload = $file->move(public_path($path), $new_name);
        
        if( !$upload ){
            return response()->json(['status'=>0,'msg'=>'Something went wrong, upload new picture failed.']);
        }else{
            //Get Old picture
            $oldPicture = User::find(Auth::user()->id)->getAttributes()['picture'];

            if( $oldPicture != '' ){
                if( \File::exists(public_path($path.$oldPicture))){
                    \File::delete(public_path($path.$oldPicture));
                }
            }

            //Update DB
            $update = User::find(Auth::user()->id)->update(['picture'=>$new_name]);

            if( !$upload ){
                return response()->json(['status'=>0,'msg'=>'Something went wrong, updating picture in db failed.']);
            }else{
                return response()->json(['status'=>1,'msg'=>'Your profile picture has been updated successfully']);
            }
        }
    }

    public function changePassword(Request $request){
            //Validate form
            $validator = \Validator::make($request->all(),[
                'oldpassword'=>[
                    'required', function($attribute, $value, $fail){
                        if( !\Hash::check($value, Auth::user()->password) ){
                            return $fail(__('The current password is incorrect'));
                        }
                    },
                    'min:8',
                    'max:30'
                ],
                'newpassword'=>'required|min:8|max:30',
                'cnewpassword'=>'required|same:newpassword'
            ],[
                'oldpassword.required'=>'Enter your current password',
                'oldpassword.min'=>'Old password must have atleast 8 characters',
                'oldpassword.max'=>'Old password must not be greater than 30 characters',
                'newpassword.required'=>'Enter new password',
                'newpassword.min'=>'New password must have atleast 8 characters',
                'newpassword.max'=>'New password must not be greater than 30 characters',
                'cnewpassword.required'=>'ReEnter your new password',
                'cnewpassword.same'=>'New password and Confirm new password must match'
            ]);

            if( !$validator->passes() ){
                return response()->json(['status'=>0,'error'=>$validator->errors()->toArray()]);
            }else{
                
            $update = User::find(Auth::user()->id)->update(['password'=>\Hash::make($request->newpassword)]);

                if( !$update ){
                    return response()->json(['status'=>0,'msg'=>'Something went wrong, Failed to update password in db']);
                }else{
                    return response()->json(['status'=>1,'msg'=>'Your password has been changed successfully']);
                }
         }
        
    }

    public function create() {
       
        $departments = Department::all();
        return view('dashboards.cso.scheme_create',compact('departments'));
    }
    public function store(Request $request) {
      
        try {
         // 🔹 New Scheme: Insert new record in both tables
                    $dept_id = $request->input('dept_id');
                    $scheme_name = $request->input('scheme_name');
                    $scheme_short_name = $request->input('scheme_short_name');

                    // Step 2: insert scheme record first (without file)
                    $scheme = Scheme::create([
                        'dept_id' => $dept_id,
                        'scheme_name' => $scheme_name,
                        'scheme_short_name' => $scheme_short_name,
                      
                    ]);

                    $scheme_id = Scheme::orderBy('scheme_id','desc')->take(1)->value('scheme_id');
              
                    Session::put('scheme_id', $scheme_id); // ✅ store in session

                    // Step 3: handle evaluation file upload (after scheme_id generated)
                    $eval_report_file_name = '';
                    if ($request->hasFile('eval_upload_report')) {
                        $eval_upload_report = $request->file('eval_upload_report');
                        $rev = Attachment::where('scheme_id', $scheme_id)->value('couch_rev_id');
                        $extended = new Couchdb();
                        $extended->InitConnection();
                        $status = $extended->isRunning();
                        $doc_id = "scheme_" . $scheme_id;
                        $docid = 'eval_report_' . mt_rand(1000000000, 9999999999);

                        $path['id'] = $docid;
                        $path['tmp_name'] = $eval_upload_report->getRealPath();
                        $path['extension'] = $eval_upload_report->getClientOriginalExtension();
                        $path['name'] = $doc_id . '_' . $path['id'] . '.' . $path['extension'];

                        $out = $extended->createAttachmentDocument($this->envirment['database'], $doc_id, $rev, $path);
                        $array = json_decode($out, true);
                        $rev = $array['rev'] ?? null;

                        if ($rev) {
                            Attachment::where('scheme_id', $scheme_id)->update(['couch_rev_id' => $rev]);
                        }

                        $eval_report_file_name = $path['name'];

                        // update the scheme record after upload
                        $scheme->update(['eval_scheme_report' => $eval_report_file_name]);
                    }

                    // Step 4: insert proposal linked with scheme_id
                    $proposal = DB::table('itransaction.proposals')->insert([
                        'scheme_id' => $scheme_id,
                        'dept_id' => $dept_id,
                        'scheme_name' => $scheme_name,
                        'scheme_short_name' => $scheme_short_name,
                        'eval_scheme_report' => $eval_report_file_name,
                    ]);

                    $draft_id = Proposal::orderBy('draft_id','desc')->take(1)->value('draft_id');

                    Session::put('draft_id', $draft_id); // ✅ store in session

                    Activitylog::create([
                        'userid' => Auth::user()->id,
                        'ip' => $request->ip(),
                        'activity' => 'Scheme Submited By from CSO AND CMO Office',
                        'officecode' => $dept_id,
                        'pagereferred' => $request->url(),
                    ]);


                    //Direct Forward to GAD
                        $data = [];
                        $dept_id = Auth::user()->dept_id;
                        $data['created_at'] = date('Y-m-d h:i:s');
                        $data['status_id'] = '23';
                        $data['user_id'] = Auth::user()->id;
                        $data['created_by'] = Auth::user()->name;
                        $data['dept_id'] = $dept_id;
                        $data['draft_id'] = $draft_id;
                        $data['remarks'] = "This Proposal is created by CSO and CMO Level";
                        $data['forward_id'] = 1;
                        $data['forward_btn_show'] = 1;
                        $s_id = '23';
                     $update = SchemeSend::where('draft_id', $draft_id)->latest()->first();

                    if($update){
                        $update->update($data);
                    }else{
                        SchemeSend::insert($data);
                    }
                    Proposal::where('draft_id', $draft_id)->update(['status_id'=>$s_id]);


                    //     $email = "liltosopsu@gufum.com";
                    // // $email = ["direvl@gujarat.gov.in","ds-plan-gad@gujarat.gov.in"];
                    //     $details = [
                    //         'scheme_name' =>  (!is_null($draft_id)) ? Proposal::where('draft_id','=',$draft_id)->value('scheme_name') : '-' ,
                    //         'department' => (!is_null(Auth::user()->dept_id)) ? department_name(Auth::user()->dept_id) : '-',
                    //         'hod_name' => "CSO AND CMO will generated this Scheme"
                    //     ];
                    //     Mail::to($email)->send(new ForwardProposalMail($details));

                return response()->json(true);
        } catch (\Throwable $th) {
            return response()->json($th->getMessage());
        }

    }
}
