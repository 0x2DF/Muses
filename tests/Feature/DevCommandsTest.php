<?php

use Illuminate\Foundation\DevCommands;

test('the dev command runs the server and vite without a queue worker', function () {
    expect(array_column(DevCommands::commands(), 'name'))
        ->toContain('server', 'vite')
        ->not->toContain('queue');
});
