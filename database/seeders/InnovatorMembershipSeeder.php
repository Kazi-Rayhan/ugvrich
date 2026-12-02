<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class InnovatorMembershipSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            $this->command?->warn('The Innovator Member demo seeder is available in local and testing environments.');

            return;
        }

        $profiles = [
            'member' => [
                ['Nusrat Jahan', 'ugv', 'CSE-24-014'],
                ['Md. Ibrahim Hossain', 'ugv', 'CSE-23-029'],
                ['Tahmina Akter', 'ugv', 'BBA-24-008'],
                ['Arifur Rahman', 'ugv', 'EEE-23-017'],
                ['Maliha Tasnim', 'external', 'ME-24-031'],
                ['Samin Ahmed', 'ugv', 'CE-24-006'],
                ['Tanjila Sultana', 'ugv', 'PH-23-019'],
                ['Rafiul Islam', 'external', 'CSE-24-026'],
                ['Farzana Kabir', 'ugv', 'ENG-23-013'],
                ['Sakib Mahmud', 'ugv', 'ME-24-021'],
                ['Israt Alam', 'external', 'BBA-23-034'],
                ['Mahin Hasan', 'ugv', 'CSE-25-011'],
                ['Labiba Nawar', 'ugv', 'EEE-24-023'],
                ['Arafat Karim', 'external', 'CE-23-028'],
                ['Nafisa Sayeed', 'ugv', 'PH-25-015'],
                ['Adnan Rahman', 'ugv', 'ME-23-020'],
                ['Sharmin Diba', 'external', 'ENG-24-010'],
                ['Fahim Noor', 'ugv', 'CSE-24-044'],
                ['Ishrat Haque', 'external', 'EEE-25-018'],
                ['Anika Chowdhury', 'ugv', 'BBA-25-012'],
            ],
            'supervisor' => [
                ['Dr. Samira Rahman', 'ugv', 'Professor, Computer Science and Engineering'],
                ['Dr. Rashedul Karim', 'ugv', 'Associate Professor, Mechanical Engineering'],
                ['Farhana Yasmin', 'ugv', 'Senior Lecturer, Business Administration'],
                ['Dr. Kamal Hossain', 'external', 'Associate Professor, Electrical and Electronic Engineering'],
                ['Nabila Sultana', 'ugv', 'Assistant Professor, Public Health'],
                ['Dr. Mizanur Ahmed', 'external', 'Professor, Civil Engineering'],
                ['Sadia Ferdous', 'ugv', 'Senior Lecturer, Computer Science and Engineering'],
                ['Tanvir Mahmud', 'external', 'Lecturer, Mechanical Engineering'],
                ['Dr. Sabrina Islam', 'ugv', 'Associate Professor, Business Administration'],
                ['Mahbub Alam', 'external', 'Assistant Professor, Environmental Science'],
            ],
            'leader' => [
                ['Sayada Samia Afrin', 'ugv', 'CSE-23-005'],
                ['Iftekhar Hossain', 'ugv', 'ME-23-007'],
                ['Mehjabin Noor', 'external', 'BBA-24-003'],
                ['Shafiul Bari', 'ugv', 'EEE-24-002'],
                ['Rumaisa Karim', 'ugv', 'PH-23-004'],
                ['Nayeem Kabir', 'external', 'CE-24-009'],
                ['Jannatul Ferdous', 'ugv', 'CSE-24-001'],
                ['Sadia Mahmud', 'ugv', 'Lecturer, Computer Science and Engineering'],
                ['Faruq Ahmed', 'external', 'Lecturer, Mechanical Engineering'],
                ['Tasnim Akter', 'external', 'Assistant Professor, Public Health'],
            ],
        ];
        $password = Hash::make('InnovatorDemo2026!');

        DB::transaction(function () use ($profiles, $password) {
            $number = 0;
            foreach ($profiles as $role => $people) {
                foreach ($people as [$name, $affiliation, $credential]) {
                    $number++;
                    $user = User::firstOrCreate(['email' => Str::slug($name).'@innovator.example.test'], [
                        'name' => $name,
                        'role' => User::INNOVATOR,
                        'password' => $password,
                        'email_notifications' => false,
                    ]);
                    if (! $user->isInnovator()) {
                        continue;
                    }
                    $user->researcherProfile()->firstOrCreate([], ['phone' => sprintf('0100000%04d', $number)]);
                    $isStudent = preg_match('/^[A-Z]+-\d{2}-\d{3}$/', $credential) === 1;
                    $user->innovatorMembership()->firstOrCreate([], [
                        'member_code' => 'INV-'.Str::upper((string) Str::ulid()),
                        'team_role' => $role,
                        'member_type' => $isStudent ? 'student' : 'lecturer',
                        'affiliation' => $affiliation,
                        'student_id' => $isStudent ? $credential : null,
                        'designation' => $isStudent ? null : $credential,
                    ]);
                }
            }
        });
    }
}
