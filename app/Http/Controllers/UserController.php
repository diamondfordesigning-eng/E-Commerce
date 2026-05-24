<?php

namespace App\Http\Controllers;

use App\Models\profile;
use App\Models\User;
use App\Models\VerificationCode;
use Illuminate\Auth\Events\Validated;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use SomarKesen\TelegramGateway\Facades\TelegramGateway; 
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;


class UserController extends Controller
{   /*
    public function sendVerificationCode(Request $request)
    {
         try {
            $validator = Validator::make($request->all(), [
                'phone_number' => 'required|string|unique:users,phone_number',
            ]);
    
            $validator->validate(); 
    
            $phoneNumber = $request->input('phone_number');
            $code = rand(1000, 9999);
    
            $response = TelegramGateway::sendVerificationMessage($phoneNumber, [
                'code' => $code,
                'ttl' => 300,
            ]);
    
            Log::info("Telegram Response: " . json_encode($response, JSON_PRETTY_PRINT));
    
            if ($response && $response['ok'] && isset($response['result']) && isset($response['result']['request_id'])) {
                $verificationCode = VerificationCode::create([
                    'phone_number' => $phoneNumber,
                    'code' => $code,
                    'request_id' => $response['result']['request_id'],
                    'expires_at' => now()->addMinutes(15),
                ]);
    
                return response()->json(['message' => 'Verification code sent successfully', 'verificationCode' => $verificationCode], 200);
            } elseif ($response && isset($response['error_code'])) {
                return response()->json(['error' => $response['description']], 500);
            } else {
                return response()->json(['error' => 'Unexpected response from Telegram: ' . json_encode($response)], 500);
            }
        } catch (\Exception $e) {
            Log::error('Error sending verification code: ' . $e->getMessage() . ' - Trace: ' . $e->getTraceAsString());
            return response()->json(['error' => 'Error sending verification code'], 500);
        }
    }
  */
      public function register(Request $request)
      {
        $request->validate([
              'name' => 'required|string|max:255',
              'phone_number' => 'required|string',
              'password' => 'required|string|min:6|confirmed',
          ]);
  
          $user = User::create([
              'name' => $request->name,
              'phone_number' => $request->phone_number,
              'password' => Hash::make($request->password),
           ]);
           $token= $user->createToken('auth_token')->plainTextToken;
  
           return response()->json(['message' => 'User registered successfully', 'user' => $user,'token'=>$token], 201);
      }
    /*
    public function verifyCode(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'code' => 'required|string',
        ]);
        $validator->validate();
    
        $userCode = $request->input('code');
    
        $verificationCode = VerificationCode::where('code', $userCode)
            ->where('expires_at', '>', now())
            ->first();
    
        if ($verificationCode) {
            $verificationCode->delete();
            return response()->json('ok',200);
            
        }
        else{
            return response()->json(['messag'=>'the code is rong']);
        }
    }*/
    
    public function login(Request $request)
    {
       $request->validate([
          'name'=>'required|string',
          'password'=>'required|string'
         ]);
         if (!Auth::attempt($request->only('name','password')))
         return response()->json(['message'=>'invalid name or password'],401);
       $user=  User::where('name',$request->name)->firstorfail();
      $token= $user->createToken('auth_token')->plainTextToken;
      return response()->json(['message'=>'login Saccessfully','user'=>$user,'token'=>$token],201);
    }
    public function logout(Request $request)
    {
      $request->user()->currentAccessToken()->delete();
      return response()->json(['message'=>'logout Saccessfully']);
    }
    public function show($id){
      $profile=profile::where('user_Id',$id)->firstOrFail();
      return response()->json($profile,200);
  }
  public function getusersorders($id)
  {
     $orders=User::findorfail($id)->orders;
     return response()->json($orders,200);
  }
}

