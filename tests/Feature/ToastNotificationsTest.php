<?php

namespace Tests\Feature;

use App\Livewire\Teachers\Index as TeachersIndex;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ToastNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_successful_create_dispatches_a_success_toast(): void
    {
        Livewire::test(TeachersIndex::class)
            ->call('create')
            ->set('form.name', 'Guru Uji')
            ->call('save')
            ->assertDispatched('certifypro-toast');

        $this->assertDatabaseHas('teachers', ['name' => 'Guru Uji']);
    }

    public function test_invalid_create_dispatches_an_error_toast(): void
    {
        Livewire::test(TeachersIndex::class)
            ->call('create')
            ->set('form.name', '')
            ->call('save')
            ->assertHasErrors(['form.name' => 'required'])
            ->assertDispatched('certifypro-toast');
    }
}
