<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Auth\AuthenticatesUsers;
use App\Models\User;
use App\Models\User_user_role;
use App\Models\User_user_role_deptid;
use App\Models\Department;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Facades\Auth;
use App\Rules\CaptchaRule;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class LoginController extends Controller {
    /*
    |--------------------------------------------------------------------------
    | Login Controller
    |--------------------------------------------------------------------------
    |
    | This controller handles authenticating users for the application and
    | redirecting them to your home screen. The controller uses a trait
    | to conveniently provide its functionality to your applications.
    |
    */

    use AuthenticatesUsers;

    /**
     * Where to redirect users after login.
     *
     * @var string
     */
    protected $redirectTo = RouteServiceProvider::HOME;
    
      protected function redirectTo(){
          if(Auth::user()->role == 25) {
              return route('admin.dashboard');
          } 
      }
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
      Auth::viaRemember();
      $this->middleware('guest')->except('logout');
    }
   
    // public function showLogin()
    // {
      
    //   return view('auth.login');
    // }

  
    public function login(Request $request): RedirectResponse {
        $request->validate([
            'email'    => 'required|email',
            'password' => 'required',
            'captcha'  => ['required', new CaptchaRule]
        ]);
        $input = $request->all();

        $remember =  (isset($input) and array_key_exists('remember',$input))  ? true : false;
        if( Auth::attempt(array('email'=>$input['email'], 'password'=>$input['password']),$remember) ){

             $user_id = Auth::user()->id;
             $find_user = User::where('email','=',$input['email'])->latest()->first();

              if ($find_user->is_first_login == true && in_array($find_user->role_manage, [0, 1, 2])) {
                  return redirect()->route('force.reset', ['id' => $find_user->id]);
              }
             if($request->login_user ==  $find_user->login_user){
                 if (Auth::user()->role == 25) {
                   return redirect()->route('admin.dashboard');
                 }
                 if(Auth::user()->role <= 22 && Auth::user()->role_manage == 0){ //concern Department Login
                     return redirect()->route('dashboard');   
                 }
                 if(Auth::user()->role <= 22 && Auth::user()->role_manage == 1){ //GAD Department Login
                   return redirect()->route('gadsec.dashboard');
                 }
                 if((Auth::user()->role == 23 || Auth::user()->role == 24) && Auth::user()->role_manage == 2){ //Direct EVL Login
                   return redirect()->route('evaldir.dashboard');
                 }
                 if(Auth::user()->role_manage == 3 || Auth::user()->role_manage == 4){ //EVL DD and ro  Login
                   return redirect()->route('evaldd.dashboard');
                 }
                if(Auth::user()->role_manage == 5){ //CSO and CMO Login
                   return redirect()->route('cso.dashboard');
                 }
             }else{
               return redirect('login')->withError("You don't have use diffrent email for diffrent department login. please set proper email and password.");
             }
             
        }else{
            return redirect('login')->withError('Email and password are incorrect.please try again.');
        }
 
    }

    public function logout(Request $request): RedirectResponse {
      
      Auth::logout();
  
      $request->session()->invalidate();
  
      $request->session()->regenerateToken();
        return redirect('login');
    }
    public function refreshCaptcha()
    {
        return response()->json(['captcha'=> captcha_img('flat')]);
    }
    public function forceReset($id)
    {
        $user = User::find($id);

        if (!$user) {
            return redirect()->route('login')->withError("User not found.");
        }

        return view('auth.force-reset', compact('user'));
    }

      public function forceResetSubmit(Request $request)
      {
      
        $userId = Crypt::decrypt($request->user_id);

          $request->validate([
              'email' => [
                  'required',
                  'email',
                  Rule::unique('users', 'email')->ignore($userId),
              ],
              'password' => 'required|confirmed',
          ]);

          $user = DB::table('public.users')->where('id', $userId)->first();
 
          if (!$user) {
              return back()->withErrors(['error' => 'User not found']);
          }

         $updated = DB::table('public.users')
              ->where('id', $userId)
              ->update([
                  'email'          => $request->email,
                  'password'       => Hash::make($request->password),
                  'is_first_login' => false,
              ]);

          if ($updated === 0) {
              return back()->withErrors(['error' => 'Nothing was updated']);
          }
          Auth::logout();

          return redirect('login')->withSuccess('Credentials updated. Please login with new email & password.');
      }


}
