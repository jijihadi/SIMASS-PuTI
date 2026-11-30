<?php

use App\Models\TicketMessage;

it('formats bold and italic in system and luna messages', function (string $sender) {
    $msg = new TicketMessage([
        'sender_type' => $sender,
        'message' => "ℹ️ **Status Diperbarui:** oleh **Budi**.\n\n*Catatan teknisi:* 5 * 3",
    ]);

    expect((string) $msg->formattedMessage())->toBe(
        "ℹ️ <strong>Status Diperbarui:</strong> oleh <strong>Budi</strong>.<br />\n<br />\n<em>Catatan teknisi:</em> 5 * 3"
    );
})->with(['system', 'ai_luna']);

it('escapes html before formatting', function () {
    $msg = new TicketMessage([
        'sender_type' => 'system',
        'message' => '**<script>alert(1)</script>**',
    ]);

    expect((string) $msg->formattedMessage())
        ->toBe('<strong>&lt;script&gt;alert(1)&lt;/script&gt;</strong>');
});

it('keeps human messages plain', function (string $sender) {
    $msg = new TicketMessage(['sender_type' => $sender, 'message' => '**bukan tebal** <b>x</b>']);

    expect((string) $msg->formattedMessage())->toBe('**bukan tebal** &lt;b&gt;x&lt;/b&gt;');
})->with(['user', 'staff']);
