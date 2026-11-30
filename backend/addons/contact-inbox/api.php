<?php
declare(strict_types=1);

// Addon-defined API route — no core file is touched.
Flight::route('GET /contact-inbox/stats', function (): void {
    try {
        $col = \Flight::bangron()->getClient()->selectCollection('cms', 'contact_messages');
        \Flight::json([
            'ok' => true,
            'total' => $col->count(),
            'unread' => $col->count(['status' => 'new']),
        ]);
    } catch (\Throwable $e) {
        \Flight::json(['error' => true, 'message' => $e->getMessage()], 500);
    }
});
