<?php
namespace App\Filament\Pages;
use App\Models\Setting;
use Filament\Pages\Page;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
class FooterSettings extends Page {
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-document-text';
    protected string $view = 'filament.pages.footer-settings';
    protected static ?string $slug = 'pied-de-page';
    public array $data = [];
    public static function getNavigationLabel(): string { return app()->getLocale()==='en' ? 'Footer and legal information' : 'Pied de page et informations légales'; }
    public function getTitle(): string { return static::getNavigationLabel(); }
    public static function getNavigationGroup(): ?string { return \App\Filament\Support\AdminNavigation::label(\App\Filament\Support\AdminNavigation::CONFIGURATION); }
    public static function canAccess(): bool { return (bool) Auth::guard('admin')->user()?->is_admin; }
    public static function fields(): array { return [
        'whatsapp' => ['WhatsApp (URL HTTPS)', 'WhatsApp (HTTPS URL)'],
        'address' => ['Adresse', 'Address'],
        'facebook' => ['Facebook (URL HTTPS)', 'Facebook (HTTPS URL)'],
        'instagram' => ['Instagram (URL HTTPS)', 'Instagram (HTTPS URL)'],
        'linkedin' => ['LinkedIn (URL HTTPS)', 'LinkedIn (HTTPS URL)'],
        'description_fr' => ['Description (FR)', 'Description (FR)'],
        'description_en' => ['Description (EN)', 'Description (EN)'],
        'terms_fr' => ['Conditions d’utilisation (FR)', 'Terms of use (FR)'],
        'terms_en' => ['Conditions d’utilisation (EN)', 'Terms of use (EN)'],
        'sales_fr' => ['Conditions de vente (FR)', 'Terms of sale (FR)'],
        'sales_en' => ['Conditions de vente (EN)', 'Terms of sale (EN)'],
        'privacy_fr' => ['Politique de confidentialité (FR)', 'Privacy policy (FR)'],
        'privacy_en' => ['Politique de confidentialité (EN)', 'Privacy policy (EN)'],
        'refund_fr' => ['Politique de remboursement (FR)', 'Refund policy (FR)'],
        'refund_en' => ['Politique de remboursement (EN)', 'Refund policy (EN)'],
        'legal_fr' => ['Mentions légales (FR)', 'Legal notice (FR)'],
        'legal_en' => ['Mentions légales (EN)', 'Legal notice (EN)'],
]; }
    public function mount(): void { abort_unless(static::canAccess(),403); foreach(static::fields() as $k=>$labels) $this->data[$k]=Setting::get('footer_'.$k, $k==='name'?'GESTPHAR':''); }
    public function save(): void {
        abort_unless(static::canAccess(),403);
        $rules=[];
        foreach(static::fields() as $k=>$labels) {
            $rules['data.'.$k]=['nullable','string','max:'.(str_contains($k,'_')?30000:500)];
            if(in_array($k,['logo','whatsapp','facebook','instagram','linkedin'],true)) $rules['data.'.$k][]='url:https';
            if($k==='email') $rules['data.'.$k][]='email';
        }
        $values=$this->validate($rules)['data'];
        DB::transaction(function() use($values){ foreach(static::fields() as $k=>$labels) Setting::set('footer_'.$k,trim($values[$k]??'')); });
        Notification::make()->title(app()->getLocale()==='en'?'Saved':'Enregistré')->success()->send();
    }
}
