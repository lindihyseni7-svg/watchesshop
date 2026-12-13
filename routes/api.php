<?php
declare(strict_types=1);

// JSON endpoints used by cart, favorites, contact and newsletter interactions.
use App\Repositories\ProductRepository;
use App\Repositories\CommunicationRepository;
use App\Services\CartService;
use App\Services\FavoriteService;

return [
    'POST /api/cart/add' => function (): never {
        verify_csrf();
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $productId = (int) ($input['product_id'] ?? 0);
        $quantity = (int) ($input['quantity'] ?? 1);
        $product = (new ProductRepository())->find($productId);
        if (!$product) {
            json_response(['message' => 'Produkti nuk u gjet.'], 404);
        }
        $cart = new CartService();
        $inCart = $cart->quantity($productId);
        if ((int) $product['stock'] <= $inCart) {
            json_response(['message' => 'Nuk ka me stok per kete model.'], 409);
        }
        $cart->add($productId, min($quantity, (int) $product['stock'] - $inCart));
        $details = $cart->details(new ProductRepository());
        json_response([
            'message' => $product['emri'] . ' u shtua ne shporte.',
            'cart_count' => $cart->count(),
            'cart_total' => money($details['total']),
        ]);
    },
    'POST /api/cart/update' => function (): never {
        verify_csrf();
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $productId = (int) ($input['product_id'] ?? 0);
        $quantity = (int) ($input['quantity'] ?? 0);
        $product = (new ProductRepository())->find($productId);
        if ($product && $quantity > (int) $product['stock']) {
            $quantity = (int) $product['stock'];
        }
        $cart = new CartService();
        $cart->update($productId, $quantity);
        $details = $cart->details(new ProductRepository());
        $lineTotal = null;
        foreach ($details['items'] as $item) {
            if ((int) $item['product']['id'] === (int) ($input['product_id'] ?? 0)) {
                $lineTotal = money($item['subtotal']);
                break;
            }
        }
        json_response([
            'message' => 'Shporta u perditesua.',
            'cart_count' => $cart->count(),
            'cart_total' => money($details['total']),
            'line_total' => $lineTotal,
            'quantity' => $cart->quantity($productId),
            'shipping' => $details['shipping'] > 0 ? money($details['shipping']) : null,
            'grand_total' => money($details['grand_total']),
        ]);
    },
    'POST /api/favorites/toggle' => function (): never {
        verify_csrf();
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $productId = (int) ($input['product_id'] ?? 0);
        if (!(new ProductRepository())->find($productId)) {
            json_response(['message' => 'Produkti nuk u gjet.'], 404);
        }
        $favorites = new FavoriteService();
        $active = $favorites->toggle($productId);
        json_response([
            'message' => $active ? 'U shtua ne listen e deshirave.' : 'U hoq nga lista e deshirave.',
            'active' => $active,
            'favorites_count' => $favorites->count(),
        ]);
    },
    'POST /api/contact' => function (): never {
        verify_csrf();
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $name = trim((string) ($input['name'] ?? ''));
        $email = filter_var($input['email'] ?? '', FILTER_VALIDATE_EMAIL);
        $subject = trim((string) ($input['subject'] ?? ''));
        $message = trim((string) ($input['message'] ?? ''));
        if (is_honeypot_filled($input)) {
            json_response(['message' => 'Mesazhi u dergua. Do te kontaktojme se shpejti.']);
        }
        if ($name === '' || mb_strlen($name) > 120 || !$email || $subject === '' || mb_strlen($subject) > 160
            || mb_strlen($message) < 10 || mb_strlen($message) > 5000) {
            json_response(['message' => 'Ploteso te gjitha fushat me te dhena valide.'], 422);
        }
        if (!throttle_form('contact')) {
            json_response(['message' => 'Ke derguar shume mesazhe. Provo perseri pas pak minutash.'], 429);
        }
        (new CommunicationRepository())->saveMessage($name, $email, $subject, $message);
        json_response(['message' => 'Mesazhi u dergua. Do te kontaktojme se shpejti.']);
    },
    'POST /api/sell-watch' => function (): never {
        verify_csrf();
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $name = trim((string) ($input['name'] ?? ''));
        $email = filter_var($input['email'] ?? '', FILTER_VALIDATE_EMAIL);
        $brand = trim((string) ($input['watch_brand'] ?? ''));
        $reference = trim((string) ($input['watch_reference'] ?? ''));
        $condition = trim((string) ($input['condition'] ?? ''));
        if (is_honeypot_filled($input)) {
            json_response(['message' => 'Kerkesa per vleresim u regjistrua. Do te kontaktojme se shpejti.']);
        }
        if ($name === '' || !$email || $brand === '' || $reference === '' || $condition === '') {
            json_response(['message' => 'Ploteso emrin, emailin, brendin, referencen dhe gjendjen e ores.'], 422);
        }
        $imageLink = trim((string) ($input['image_link'] ?? ''));
        if ($imageLink !== '' && !preg_match('#^https?://#i', $imageLink)) {
            json_response(['message' => 'Linku i fotove duhet te filloje me http:// ose https://.'], 422);
        }
        $year = (int) ($input['watch_year'] ?? 0);
        if ($year !== 0 && ($year < 1900 || $year > (int) date('Y'))) {
            json_response(['message' => 'Viti i ores nuk eshte valid.'], 422);
        }
        if (!throttle_form('sell-watch', 3, 3600)) {
            json_response(['message' => 'Ke derguar disa kerkesa. Provo perseri me vone.'], 429);
        }
        (new CommunicationRepository())->saveWatchSaleRequest([
            'name' => $name,
            'email' => (string) $email,
            'phone' => trim((string) ($input['phone'] ?? '')),
            'watch_brand' => $brand,
            'watch_reference' => $reference,
            'watch_year' => (int) ($input['watch_year'] ?? 0),
            'watch_condition' => $condition,
            'included_items' => trim((string) ($input['included'] ?? '')),
            'image_link' => mb_substr($imageLink, 0, 500),
            'notes' => mb_substr(trim((string) ($input['notes'] ?? '')), 0, 3000),
        ]);
        json_response(['message' => 'Kerkesa per vleresim u regjistrua. Do te kontaktojme se shpejti.']);
    },
    'POST /api/newsletter' => function (): never {
        verify_csrf();
        $input = json_decode(file_get_contents('php://input'), true) ?: $_POST;
        $email = filter_var($input['email'] ?? '', FILTER_VALIDATE_EMAIL);
        if (!$email) {
            json_response(['message' => 'Shkruaj nje email valide.'], 422);
        }
        if (is_honeypot_filled($input) || !throttle_form('newsletter')) {
            json_response(['message' => 'U regjistrove per lajmet tona.']);
        }
        (new CommunicationRepository())->subscribe($email);
        json_response(['message' => 'U regjistrove per lajmet tona.']);
    },
];
