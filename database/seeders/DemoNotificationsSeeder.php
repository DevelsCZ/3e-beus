<?php

declare(strict_types=1);

namespace Database\Seeders;

use Database\Seeders\Concerns\SeedsPlatformContent;
use Devels\ContactForms\Contracts\Models\ContactForm as ContactFormContract;
use Devels\ContactForms\Contracts\Models\FormSubmission as FormSubmissionContract;
use Devels\Platform\I18n\Locales;
use Devels\Platform\Notifications\StaffNotifications;
use Devels\Shop\Contracts\Models\Order as OrderContract;
use Devels\Shop\Orders\OrderStatus;
use Devels\Shop\Support\Money;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * A few unread notes in the admin's bell, as a shop that trades has: the two
 * newest orders nobody has confirmed yet and the newest message from a contact form. The
 * reference's demo left its super administrator five; a bell that is empty on the first
 * login looks broken rather than quiet. Demo content, local only.
 *
 * Sent through Core's `StaffNotifications`, worded as the shop and the contact forms word
 * them, so they reach whoever may act on them — the super administrator and the demo
 * administrator — and open the order or the message. The demo seeders hold those events
 * back while they place orders and store messages, so nobody is mailed; these are only
 * the bell's. Seeded once: a site whose bell has anything in it is left alone.
 */
final class DemoNotificationsSeeder extends Seeder
{
    use SeedsPlatformContent;

    public function run(): void
    {
        if (! Schema::hasTable('notifications') || DB::table('notifications')->exists()) {
            return;
        }

        // In the administration's language: the note is stored as written.
        $previous = app()->getLocale();
        $queue = config('queue.default');
        app()->setLocale(app(Locales::class)->defaultAdminLocale());
        // Written now, not queued: a database notification is a queued job, and a fresh
        // install has no worker yet — the bell would stay empty until somebody started one.
        config(['queue.default' => 'sync']);

        try {
            $this->orders();
            $this->message();
        } finally {
            app()->setLocale($previous);
            config(['queue.default' => $queue]);
        }
    }

    private function orders(): void
    {
        if (! $this->pluginEnabled('shop')) {
            return;
        }

        $orders = $this->model(OrderContract::class)::query()
            ->where('status', OrderStatus::Placed->value)
            ->latest('placed_at')
            ->limit(2)
            ->get()
            ->reverse();

        foreach ($orders as $order) {
            app(StaffNotifications::class)->notify(
                'shop.orders.view',
                (string) __('shop::admin.notifications.order_placed', ['number' => $order->orderNumber()]),
                (is_string($name = $order->getAttribute('customer_name')) ? $name : '').' · '.Money::of($order->totalAmount(), $order->totalCurrency())->formatted(app()->getLocale()),
                static fn (): ?string => self::url($order),
                (string) __('shop::admin.notifications.open_order'),
            );
        }
    }

    private function message(): void
    {
        if (! $this->pluginEnabled('contact-forms')) {
            return;
        }

        $submission = $this->model(FormSubmissionContract::class)::query()->latest()->first();
        $form = $submission instanceof Model ? $this->model(ContactFormContract::class)::query()->find($submission->getAttribute('contact_form_id')) : null;

        if (! $submission instanceof Model || ! $form instanceof ContactFormContract) {
            return;
        }

        app(StaffNotifications::class)->notify(
            'contact-forms.submissions.view',
            (string) __('contact-forms::admin.notifications.received', ['form' => $form->formName()]),
            null,
            static fn (): ?string => self::url($submission),
            (string) __('contact-forms::admin.notifications.open'),
        );
    }

    /**
     * The record's page in the panel, asked of whichever resource the panel has for it —
     * the plugin's resource classes are not its public API — or no link where no panel is
     * booted to build it.
     */
    private static function url(Model $record): ?string
    {
        if (! app()->bound('filament')) {
            return null;
        }

        try {
            $resource = Filament::getModelResource($record);

            return is_string($resource) && is_a($resource, Resource::class, true) && $resource::hasPage('view')
                ? $resource::getUrl('view', ['record' => $record])
                : null;
        } catch (Throwable) {
            return null;
        }
    }
}
