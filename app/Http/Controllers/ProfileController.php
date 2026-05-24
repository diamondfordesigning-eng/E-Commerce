<?php

namespace App\Http\Controllers;

use App\Models\profile;
use GuzzleHttp\Psr7\Response;
use Illuminate\Http\Request;

class ProfileController extends Controller
{
    public function store(Request $request){
        $profile=profile::create([
           'user_id'=>$request->user_id, 'first_name'=>$request->first_name,'last_name'=>$request->last_name,'avatar_url'=>$request->avatar_url,'address'=>$request->address
        ]);
        return response()->json($profile,201);

}
public function index(){
    $profiles=profile::all();
    return response()->json($profiles);
}
public function update(Request $request,$id){
    $profile=profile::findOrfail($id);
    $profile->update($request->all());
    return response()->json($profile,200);
}
public function destroy($id){
    $profile=profile::findOrfail($id);
    $profile->delete();
    return response()->json(null,204);
}
}
