<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Carbon\CarbonInterface;
use Database\Seeders\Concerns\SeedsPlatformContent;
use Devels\Geography\Support\Address;
use Devels\Platform\Demo\Concerns\InventsDemoPeople;
use Devels\Platform\Models\UserId;
use Devels\Shop\Contracts\Models\Order as OrderContract;
use Devels\Shop\Contracts\Models\Product as ProductContract;
use Devels\Shop\Contracts\Models\ShippingMethod as ShippingMethodContract;
use Devels\Shop\Events\OrderPaid;
use Devels\Shop\Events\OrderPlaced;
use Devels\Shop\Events\OrderRefunded;
use Devels\Shop\Events\OrderStatusChanged;
use Devels\Shop\Orders\OrderDraft;
use Devels\Shop\Orders\OrderLine;
use Devels\Shop\Orders\Orders;
use Devels\Shop\Orders\OrderStatus;
use Devels\Shop\Shipping\PickupPoint;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Event;

/**
 * Twenty-four demo orders in every status the reference's had: three new,
 * three confirmed, four processing, four shipped, six delivered — those paid, the new ones
 * still waiting for their transfer — three cancelled and one refunded. Enough to look like a shop that trades, few enough to read
 * (the owner, 2 Oct 2026). Demo content, local only; needs the `shop` plugin and the
 * products the shop's demo (`ShopDemoSeeder`) made.
 *
 * Placed and moved through the shop's own `Orders`, never written as rows: the numbers,
 * prices, totals, stock and status times come out the way a real order's would, and an
 * order the admin could never have reached cannot be seeded. The reference's factory
 * invented product names and prices out of nothing; here every line is a demo product. The
 * reference's orders never touched stock, so neither do these in the end: what an order
 * takes is put back once it is placed, and the catalogue keeps the stock the reference
 * showed — with sixty-five orders against ten or twenty pieces a product, anything else
 * would sell the demo shop empty. What does not happen is mail: the events that tell
 * the customer and the staff are held back, so seeding a machine sends nobody anything.
 * The dates are moved back afterwards, oldest delivered, newest just placed, so the list
 * reads like a quarter of trade rather than one second of it.
 *
 * Every other order belongs to one of `DemoCustomersSeeder`'s twelve customers, each once,
 * `DemoCustomersSeeder` made — the addresses the reference's own orders are made out to —
 * sent to the address they saved, or a guest's street for the two without one; the rest
 * are guests, as all of the reference's were. Seeded
 * once: an order has no natural key, and a second run that finds any of these customers'
 * orders leaves the shop alone.
 */
final class DemoOrdersSeeder extends Seeder
{
    use InventsDemoPeople;
    use SeedsPlatformContent;

    /**
     * Oldest first; one letter per order. Delivered and the odd refund at the back, the
     * new ones at the front, and a cancellation now and then in between.
     */
    private const string TIMELINE = 'DDCDDRDD'.'SSSCS'.'PPPP'.'KKCK'.'NNN';

    /**
     * How each order ships and is paid, in timeline order: mostly a pick-up point and a
     * transfer, cash on delivery now and then, a few collected in person and paid in cash.
     *
     * @var list<array{0: string, 1: string}>
     */
    private const array METHODS = [
        ['zasilkovna', 'prevod'], ['ppl', 'dobirka'], ['zasilkovna', 'prevod'], ['osobni', 'hotove'],
        ['zasilkovna', 'prevod'], ['ppl', 'prevod'], ['zasilkovna', 'dobirka'], ['ppl', 'dobirka'],
        ['zasilkovna', 'prevod'], ['zasilkovna', 'prevod'], ['ppl', 'dobirka'], ['osobni', 'hotove'],
        ['zasilkovna', 'prevod'], ['ppl', 'prevod'], ['ppl', 'dobirka'], ['zasilkovna', 'prevod'],
        ['zasilkovna', 'dobirka'], ['ppl', 'dobirka'], ['zasilkovna', 'prevod'], ['osobni', 'hotove'],
        ['ppl', 'prevod'], ['zasilkovna', 'prevod'], ['ppl', 'dobirka'], ['zasilkovna', 'prevod'],
    ];

    /**
     * The four guests who had the spring newsletter's code — each once, as it allows.
     */
    private const array DISCOUNTED = [5, 9, 13, 21];

    /**
     * Guests come from further down the invented list than any subscriber.
     */
    private const int GUEST_OFFSET = 200;

    /**
     * What each product had before the orders, by SKU — and has again after each one.
     *
     * @var array<string, int>
     */
    private array $stock = [];

    /**
     * @var list<array{line1: string, city: string, postal: string}>
     */
    private const array GUEST_ADDRESSES = [
        ['line1' => 'Vinohradská 12', 'city' => 'Praha', 'postal' => '120 00'],
        ['line1' => 'Masarykova 8', 'city' => 'Brno', 'postal' => '602 00'],
        ['line1' => 'Nádražní 45', 'city' => 'Ostrava', 'postal' => '702 00'],
        ['line1' => 'Palackého 3', 'city' => 'Olomouc', 'postal' => '779 00'],
        ['line1' => 'Husova 21', 'city' => 'Plzeň', 'postal' => '301 00'],
        ['line1' => 'Komenského 7', 'city' => 'Liberec', 'postal' => '460 01'],
        ['line1' => 'Štefánikova 15', 'city' => 'Hradec Králové', 'postal' => '500 02'],
    ];

    /**
     * The Packeta boxes the pick-up orders go to, one in each town the orders are made out
     * to: the customer names a point at the checkout, and nobody sends a parcel across the
     * country to collect it. Typed by hand, as the kit's own checkout takes them.
     *
     * @var array<string, array{name: string, address: string}>
     */
    private const array PICKUP_POINTS = [
        'Praha' => ['name' => 'Z-BOX Praha 2 – Vinohrady', 'address' => 'Vinohradská 48, 120 00 Praha'],
        'Brno' => ['name' => 'Z-BOX Brno – střed', 'address' => 'Kounicova 12, 602 00 Brno'],
        'Ostrava' => ['name' => 'Z-BOX Ostrava – Přívoz', 'address' => 'Nádražní 120, 702 00 Ostrava'],
        'Olomouc' => ['name' => 'Z-BOX Olomouc – centrum', 'address' => 'Třída Svobody 21, 779 00 Olomouc'],
        'Plzeň' => ['name' => 'Z-BOX Plzeň – Americká', 'address' => 'Americká 34, 301 00 Plzeň'],
        'Liberec' => ['name' => 'Z-BOX Liberec – centrum', 'address' => 'Moskevská 18, 460 01 Liberec'],
        'Hradec Králové' => ['name' => 'Z-BOX Hradec Králové – centrum', 'address' => 'Gočárova třída 9, 500 02 Hradec Králové'],
        'České Budějovice' => ['name' => 'Z-BOX České Budějovice – centrum', 'address' => 'Lannova třída 26, 370 01 České Budějovice'],
        'Pardubice' => ['name' => 'Z-BOX Pardubice – centrum', 'address' => 'Palackého třída 15, 530 02 Pardubice'],
        'Bratislava' => ['name' => 'Z-BOX Bratislava – Staré Mesto', 'address' => 'Obchodná 40, 811 06 Bratislava'],
        'Košice' => ['name' => 'Z-BOX Košice – Staré Mesto', 'address' => 'Štúrova 7, 040 01 Košice'],
    ];

    /**
     * The reference's factory left a note on about half its orders.
     *
     * @var list<string>
     */
    private const array NOTES = [
        'Prosím doručit po 17. hodině.',
        'Zboží prosím zabalit jako dárek.',
        'Před doručením prosím zavolejte.',
        'Fakturu prosím vystavit na firmu.',
    ];

    public function run(): void
    {
        if (! $this->pluginEnabled('shop')) {
            return;
        }

        $orders = $this->orders();
        $model = $this->model(OrderContract::class);

        if ($model::query()->whereIn('customer_email', array_column($orders, 'email'))->exists()) {
            return;
        }

        $products = $this->products();

        if ($products === []) {
            return;
        }

        Event::fakeFor(function () use ($orders, $products): void {
            foreach ($orders as $index => $data) {
                $this->seed($index, $data, $products);
            }
        }, [OrderPlaced::class, OrderStatusChanged::class, OrderPaid::class, OrderRefunded::class]);
    }

    /**
     * @param  array{email: string, name: string, phone: string|null, note: string|null, address: Address, status: OrderStatus, paid: bool, hours_ago: int}  $data
     * @param  list<ProductContract>  $products
     */
    private function seed(int $index, array $data, array $products): void
    {
        $lines = $this->lines($index, $products);

        if ($lines === []) {
            return;
        }

        $user = User::query()->where('email', $data['email'])->first();

        // The demo methods when the shop's demo made them; a shop without any
        // places orders without a choice.
        $methods = $this->model(ShippingMethodContract::class)::query()->where('active', true)->exists()
            ? self::METHODS[$index % count(self::METHODS)]
            : [null, null];

        $orders = app(Orders::class);
        $order = $orders->place(new OrderDraft(
            customerName: $data['name'],
            customerEmail: $data['email'],
            lines: $lines,
            note: $data['note'],
            billingAddress: $data['address'],
            userId: UserId::ofUser($user),
            customerPhone: $data['phone'],
            shippingMethod: $methods[0],
            paymentMethod: $methods[1],
            discountCode: $methods[0] !== null && in_array($index, self::DISCOUNTED, true) ? 'JARO10' : null,
            // Kept only where the method delivers to a point; the shop refuses such an
            // order without one.
            pickupPoint: $methods[0] === 'zasilkovna' ? $this->pickupPoint($data['address']) : null,
        ));

        $placed = now()->subHours($data['hours_ago']);

        // Paid first, as a shop takes the money before it ships: a refund needs a payment
        // to give back, and the shop refuses one for an order nobody paid.
        if ($data['paid']) {
            $order = $orders->markPaid($order, $placed->copy()->addHours(2));
        }

        foreach ($this->path($data['status'], $order->isCollectedInPerson()) as $step) {
            $order = $orders->transition($order, $step);
        }

        $this->backdate($order, $placed);

        $model = $this->model(ProductContract::class);

        foreach ($lines as $line) {
            $sku = $line->product->sku();
            $model::query()->where('sku', $sku)->update(['stock' => $this->stock[$sku]]);
        }
    }

    /**
     * One to three demo products, one or two of each, from a rotation over the catalogue.
     *
     * @param  list<ProductContract>  $products
     * @return list<OrderLine>
     */
    private function lines(int $index, array $products): array
    {
        $count = 1 + ($index % 3 === 0 ? 1 : 0) + ($index % 7 === 0 ? 1 : 0);
        $lines = [];
        $taken = [];
        $total = count($products);

        for ($line = 0; $line < $count; $line++) {
            $quantity = ($index + $line) % 5 === 0 ? 2 : 1;
            $start = $index * 3 + $line * 5;

            // The rotation's pick, or the next product after it that can spare the pieces.
            for ($step = 0; $step < $total; $step++) {
                $product = $products[($start + $step) % $total];

                if (! in_array($product->sku(), $taken, true) && $this->stock[$product->sku()] >= $quantity) {
                    $lines[] = new OrderLine($product, $quantity);
                    $taken[] = $product->sku();

                    break;
                }
            }
        }

        return $lines;
    }

    /**
     * The steps an administrator takes from a new order to this status. An order the
     * customer collects in person is never shipped: it waits ready for pickup instead.
     *
     * @return list<OrderStatus>
     */
    private function path(OrderStatus $status, bool $collectedInPerson): array
    {
        $onward = $collectedInPerson ? OrderStatus::ReadyForPickup : OrderStatus::Shipped;

        return match ($status) {
            OrderStatus::Placed => [],
            OrderStatus::Confirmed => [OrderStatus::Confirmed],
            OrderStatus::Processing => [OrderStatus::Confirmed, OrderStatus::Processing],
            OrderStatus::Shipped, OrderStatus::ReadyForPickup => [OrderStatus::Confirmed, OrderStatus::Processing, $onward],
            OrderStatus::Delivered => [OrderStatus::Confirmed, $onward, OrderStatus::Delivered],
            OrderStatus::Cancelled => [OrderStatus::Cancelled],
            OrderStatus::Refunded => [OrderStatus::Confirmed, $onward, OrderStatus::Delivered, OrderStatus::Refunded],
        };
    }

    /**
     * The demo box in the town the order is made out to, or Prague's.
     */
    private function pickupPoint(Address $address): PickupPoint
    {
        $point = self::PICKUP_POINTS['Praha'];

        foreach (self::PICKUP_POINTS as $town => $candidate) {
            if (str_starts_with($address->city, $town)) {
                $point = $candidate;

                break;
            }
        }

        return new PickupPoint($point['name'], $point['address']);
    }

    /**
     * Every time on the order moved to the day it was placed, a day or so apart per step,
     * and none of them later than now.
     */
    private function backdate(OrderContract&Model $order, CarbonInterface $placed): void
    {
        $now = now();
        $times = ['placed_at' => $placed, 'created_at' => $placed];
        $latest = $order->getAttribute('paid_at') !== null ? $placed->copy()->addHours(2) : $placed;

        foreach (['shipped_at' => 1, 'delivered_at' => 3, 'cancelled_at' => 1] as $column => $days) {
            if ($order->getAttribute($column) !== null) {
                $times[$column] = $placed->copy()->addDays($days)->min($now);
                $latest = $times[$column]->max($latest);
            }
        }

        $times['updated_at'] = $latest;

        $order->forceFill($times)->saveQuietly();
    }

    /**
     * The demo products that are for sale, in SKU order so the rotation is the same
     * everywhere.
     *
     * @return list<ProductContract>
     */
    private function products(): array
    {
        $products = [];

        foreach ($this->model(ProductContract::class)::query()->orderBy('sku')->get() as $product) {
            if ($product->isAvailable() && $product->stockLevel() > 0) {
                $products[] = $product;
                $this->stock[$product->sku()] = $product->stockLevel();
            }
        }

        return $products;
    }

    /**
     * @return list<array{email: string, name: string, phone: string|null, note: string|null, address: Address, status: OrderStatus, paid: bool, hours_ago: int}>
     */
    private function orders(): array
    {
        $statuses = [
            'N' => OrderStatus::Placed,
            'K' => OrderStatus::Confirmed,
            'P' => OrderStatus::Processing,
            'S' => OrderStatus::Shipped,
            'D' => OrderStatus::Delivered,
            'C' => OrderStatus::Cancelled,
            'R' => OrderStatus::Refunded,
        ];

        $timeline = str_split(self::TIMELINE);
        $total = count($timeline);
        $orders = [];

        foreach ($timeline as $index => $letter) {
            $status = $statuses[$letter];

            $guest = self::GUEST_ADDRESSES[$index % count(self::GUEST_ADDRESSES)];
            $address = new Address($guest['line1'], $guest['city'], $guest['postal'], 'CZ');

            if ($index % 2 === 0) {
                // A customer, the twelve in turn, ordering to the address they saved.
                $number = intdiv($index, 2) % DemoCustomersSeeder::COUNT + 1;
                $person = DemoCustomersSeeder::customer($number);
                $saved = DemoCustomersSeeder::ADDRESSES[$number - 1] ?? null;
                $address = $saved !== null ? DemoCustomersSeeder::address($saved) : $address;
            } else {
                $person = $this->person(self::GUEST_OFFSET + $index);
            }

            // Quadratic, so the old orders spread over three months and the recent ones
            // bunch up in the last few days, the way a shop's list looks.
            $age = ($total - $index) / $total;

            $orders[] = [
                'email' => $person['email'],
                'name' => $person['name'],
                'phone' => $index % 2 === 0 ? sprintf('+420 6%02d %03d %03d', $index, ($index * 37) % 1000, ($index * 91) % 1000) : null,
                'note' => $index % 4 === 1 ? self::NOTES[intdiv($index, 4) % count(self::NOTES)] : null,
                'address' => $address,
                'status' => $status,
                // A new order waits for its bank transfer, as most do; everything the shop has
                // moved on since was paid first, and a cancelled one never was.
                'paid' => ! in_array($status, [OrderStatus::Placed, OrderStatus::Cancelled], true),
                'hours_ago' => 2 + (int) round($age * $age * 90 * 24),
            ];
        }

        return $orders;
    }
}
