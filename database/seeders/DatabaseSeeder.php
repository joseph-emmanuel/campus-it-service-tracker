<?php

namespace Database\Seeders;

use App\Enums\RequestState;
use App\Models\User;
use App\Services\ServiceRequestLifecycle;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed fictional demo accounts (every password is "password") and sample
     * requests. Requests go through the lifecycle service, so their states
     * and history follow exactly the same rules as real use.
     */
    public function run(ServiceRequestLifecycle $lifecycle): void
    {
        $alex = User::factory()->create([
            'name' => 'Alex Rivera',
            'email' => 'alex@example.com',
        ]);

        $sam = User::factory()->create([
            'name' => 'Sam Patel',
            'email' => 'sam@example.com',
        ]);

        $agent = User::factory()->agent()->create([
            'name' => 'Morgan Lee',
            'email' => 'agent@example.com',
        ]);

        // Alex: resolved and waiting for Alex to confirm (close) or reopen.
        $wifi = $lifecycle->create($alex, [
            'title' => 'Laptop will not connect to campus Wi-Fi',
            'description' => "My laptop sees the campus network but fails to connect.\nIt worked last week.",
            'category' => 'network',
            'priority' => 'high',
        ]);
        $lifecycle->transition($wifi, $agent, RequestState::InProgress);
        $lifecycle->transition($wifi, $agent, RequestState::OnHold, 'Waiting for the requester to bring the laptop to the service desk.');
        $lifecycle->transition($wifi, $agent, RequestState::InProgress);
        $lifecycle->transition($wifi, $agent, RequestState::Resolved, 'Removed the old network profile and re-enrolled the device certificate.');

        // Alex: new, not yet picked up.
        $lifecycle->create($alex, [
            'title' => 'Access to the department shared drive',
            'description' => 'I need read access to the department shared drive for the new term.',
            'category' => 'account_access',
            'priority' => 'medium',
        ]);

        // Sam: being worked on.
        $battery = $lifecycle->create($sam, [
            'title' => 'Laptop battery drains within an hour',
            'description' => 'The battery goes from full to empty in about an hour, even when idle.',
            'category' => 'hardware',
            'priority' => 'medium',
        ]);
        $lifecycle->transition($battery, $agent, RequestState::InProgress);

        // Sam: resolved and confirmed closed by Sam.
        $software = $lifecycle->create($sam, [
            'title' => 'Install statistics software',
            'description' => 'Please install the statistics package on my office computer.',
            'category' => 'software',
            'priority' => 'low',
        ]);
        $lifecycle->transition($software, $agent, RequestState::InProgress);
        $lifecycle->transition($software, $agent, RequestState::Resolved, 'Installed the latest version and activated the campus licence.');
        $lifecycle->transition($software, $sam, RequestState::Closed);

        // Sam: new.
        $lifecycle->create($sam, [
            'title' => 'Classroom projector shows no signal',
            'description' => 'The projector in the seminar room shows "no signal" when a laptop is connected.',
            'category' => 'other',
            'priority' => 'high',
        ]);
    }
}
