<?php
namespace App\Http\Controllers;
use App\Models\User;
use App\Models\SupportConversation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
class RecoveryAssistanceController extends Controller {
 public function __invoke(Request $request) {
  $email = Str::lower(trim($request->validate(['email'=>'required|email|max:255'])['email']));
  $key = 'gp-recovery-assistance:'.hash('sha256',$email);
  $ip = 'gp-recovery-ip:'.hash('sha256',(string)$request->ip());
  if (RateLimiter::tooManyAttempts($ip, 10)) abort(429);
  RateLimiter::hit($ip, 600);
  if (!RateLimiter::tooManyAttempts($key, 1)) {
   RateLimiter::hit($key, 600);
   DB::transaction(function () use ($email) {
    $user = User::query()->whereRaw('LOWER(email) = ?',[$email])->where('is_admin',false)->lockForUpdate()->first();
    if (!$user) return;
    $existing = SupportConversation::query()->where('user_id',$user->id)->where('category','password_recovery')->whereIn('status',['open','in_progress'])->first();
    if ($existing) return;
    $conversation = SupportConversation::create(['reference'=>'SUP-'.Str::upper(Str::random(16)),'user_id'=>$user->id,'subject'=>'Recuperation du compte','category'=>'password_recovery','priority'=>'normal','status'=>'open','last_message_at'=>now()]);
    $conversation->messages()->create(['sender_id'=>null,'sender_type'=>'client','message'=>'Demande non authentifiee via le formulaire de recuperation. Verifier l identite avant toute intervention. Ne jamais demander le mot de passe.']);
    foreach (User::query()->where('is_admin',true)->get() as $admin) {
     \Filament\Notifications\Notification::make()->title('Demande de recuperation du compte')->body('Identite a verifier avant toute intervention.')->actions([\Filament\Actions\Action::make('open')->label('Ouvrir la conversation')->url(route(
    'filament.admin.resources.support-conversations.conversation',
    ['record' => $conversation->id]
))])->sendToDatabase($admin);
    }
   },3);
  }
  return back()->with('status', app()->getLocale()==='en' ? 'If your email matches an account, our team will review your request. Thank you for your patience.' : 'Si votre adresse correspond a un compte GESTPHAR, notre equipe prendra en charge votre demande. Merci de patienter pendant son traitement.');
 }
}
