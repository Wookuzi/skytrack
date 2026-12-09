<?php
// ---------------------------------------------------------------------------
// Košarica. Hrani se v seji kot $_SESSION['cart'] = [id_izdelka => količina].
// Cene in imena se vedno preberejo iz baze, zato jih uporabnik ne more ponarediti.
// ---------------------------------------------------------------------------

function cart_raw(): array
{
    return $_SESSION['cart'] ?? [];
}

/** Skupno število kosov v košarici (za značko v navigaciji). */
function cart_count(): int
{
    return array_sum(cart_raw());
}

/** Nastavi količino izdelka; 0 ali manj ga odstrani. */
function cart_set(int $productId, int $quantity): void
{
    if ($quantity <= 0) {
        unset($_SESSION['cart'][$productId]);
    } else {
        $_SESSION['cart'][$productId] = $quantity;
    }
}

function cart_clear(): void
{
    unset($_SESSION['cart']);
}

/**
 * Vsebina košarice z aktualnimi podatki iz baze.
 * Vrne ['items' => [...], 'total' => float]. Izdelki, ki jih medtem ni več, se odstranijo.
 */
function cart_details(): array
{
    $cart = cart_raw();
    if (!$cart) {
        return ['items' => [], 'total' => 0.0];
    }

    $ids = array_keys($cart);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = db()->prepare("SELECT id, name, price, stock, image FROM products WHERE id IN ($placeholders)");
    $stmt->execute($ids);

    $items = [];
    $total = 0.0;
    foreach ($stmt->fetchAll() as $p) {
        $qty = $cart[$p['id']];
        $subtotal = $qty * (float) $p['price'];
        $total += $subtotal;
        $items[] = $p + ['quantity' => $qty, 'subtotal' => $subtotal];
    }

    // Odstrani izdelke, ki jih je administrator izbrisal.
    $found = array_column($items, 'id');
    foreach ($ids as $id) {
        if (!in_array($id, $found)) {
            cart_set((int) $id, 0);
        }
    }

    return ['items' => $items, 'total' => $total];
}
