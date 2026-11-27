<?php
require __DIR__.'/vendor/autoload.php';
$app = require __DIR__.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$user = Core\Models\User::findOrFail(5);
Illuminate\Support\Facades\Auth::setUser($user);
Illuminate\Support\Facades\View::share('errors', new Illuminate\Support\ViewErrorBag);
$request = Illuminate\Http\Request::create('/workspace/hris/claims/01M8B0V00243XM5GKFCQY24RCK/edit');
$request->setUserResolver(fn () => $user);
$session = new Illuminate\Session\Store('claim-render-check', new Illuminate\Session\ArraySessionHandler(120));
$session->start();
$request->setLaravelSession($session);
app()->instance('request', $request);
$claim = App\Modules\HRIS\Domain\Models\Claim::findOrFail('01M8B0V00243XM5GKFCQY24RCK');
$controller = app(App\Modules\HRIS\Application\Services\HrisOperationsController::class);
$view = $controller->claimEdit($request, $claim);
$oldItems = $view->getData()['draftItems'];
foreach ($oldItems as &$item) $item['attachments'] = [['id' => 'STALE-SESSION-ID']];
unset($item);
$session->put('_old_input', ['items' => $oldItems]);
$html = $controller->claimEdit($request, $claim)->render();
echo 'Active DB proofs: '.App\Modules\HRIS\Domain\Models\ClaimExpenseAttachment::query()
    ->whereIn('claim_expense_item_id', $claim->expenseItems()->pluck('id'))->where('is_active', true)->count().PHP_EOL;
echo 'Names rendered in edit HTML: '.collect($view->getData()['draftItems'])->flatMap(fn ($item) => $item['attachments'])
    ->filter(fn ($proof) => filled($proof['original_name'] ?? null))
    ->filter(fn ($proof) => str_contains($html, e($proof['original_name'])))->count().PHP_EOL;
echo 'Existing-proof row markup: '.substr_count($html, 'data-remove-existing-proof="').PHP_EOL;
