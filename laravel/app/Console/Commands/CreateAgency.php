<?php

namespace App\Console\Commands;

use App\Models\Amenity;
use App\Models\Agency;
use App\Models\User;
use App\Support\AmenityGroups;
use App\Support\SortOrder;
use App\Models\Tag;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

class CreateAgency extends Command
{
    protected $signature = 'agency:create
        {--agency= : نام آژانس}
        {--name= : نام مدیر آژانس}
        {--phone= : شماره موبایل مدیر}
        {--password= : رمز عبور (در غیر این صورت به‌صورت مخفی پرسیده می‌شود)}';

    protected $description = 'ساخت آژانس و کاربر مدیر آن';

    public function handle(): int
    {
        $agencyName = trim((string) ($this->option('agency') ?: $this->ask('نام آژانس')));
        $managerName = trim((string) ($this->option('name') ?: $this->ask('نام مدیر آژانس')));

        $rawPhone = (string) ($this->option('phone') ?: $this->ask('شماره موبایل مدیر (نمونه: 09xxxxxxxxx)'));
        $phone = PhoneNumber::normalize($rawPhone);

        $password = (string) $this->option('password');

        if ($password === '') {
            $password = (string) $this->secret('رمز عبور (حداقل ۸ کاراکتر)');
            $confirmation = (string) $this->secret('تکرار رمز عبور');

            if ($password !== $confirmation) {
                $this->error('رمز عبور و تکرار آن یکسان نیستند.');

                return self::FAILURE;
            }
        }

        $validator = Validator::make([
            'agency_name' => $agencyName,
            'manager_name' => $managerName,
            'phone' => $phone,
            'password' => $password,
        ], [
            'agency_name' => ['required', 'string', 'max:255'],
            'manager_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^09\d{9}$/'],
            'password' => ['required', 'string', 'min:8'],
        ], [
            'required' => ':attribute الزامی است.',
            'phone.regex' => 'شماره موبایل باید با ۰۹ شروع شود و ۱۱ رقم باشد.',
            'password.min' => 'رمز عبور باید حداقل ۸ کاراکتر باشد.',
        ], [
            'agency_name' => 'نام آژانس',
            'manager_name' => 'نام مدیر',
            'phone' => 'شماره موبایل',
            'password' => 'رمز عبور',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $message) {
                $this->error($message);
            }

            return self::FAILURE;
        }

        if (User::withTrashed()->where('phone', $phone)->exists()) {
            $this->error('این شماره موبایل قبلاً ثبت شده است.');

            return self::FAILURE;
        }

        $result = DB::transaction(function () use ($agencyName, $managerName, $phone, $password): array {
            $agency = Agency::create([
                'name' => $agencyName,
                'status' => Agency::STATUS_ACTIVE,
            ]);

            $user = new User([
                'name' => $managerName,
                'phone' => $phone,
                'email' => null,
                'password' => Hash::make($password),
                'role' => User::ROLE_MANAGER,
                'status' => User::STATUS_ACTIVE,
            ]);
            $user->agency()->associate($agency);
            $user->save();

            // Create default amenities for the new agency
            foreach (AmenityGroups::keys() as $group) {
                Amenity::create([
                    'name' => AmenityGroups::label($group),
                    'group' => $group,
                    'agency_id' => $agency->id,
                    'sort_order' => 0,
                    'is_active' => true,
                ]);
            }

            // Create default tags for the new agency
            // Based on common real estate tags
            $defaultTags = [
                ['name' => 'فوری', 'slug' => 'fori'],
                ['name' => 'ویژه', 'slug' => 'khasi'],
                ['name' => 'در حال مذاکره', 'slug' => 'mokhare'],
                ['name' => 'اجاره', 'slug' => 'ejareh'],
                ['name' => 'رهن', 'slug' => 'rahn'],
            ];
            foreach ($defaultTags as $tagData) {
                Tag::create([
                    'name' => $tagData['name'],
                    'slug' => $tagData['slug'],
                    'agency_id' => $agency->id,
                    'sort_order' => 0,
                    'is_active' => true,
                ]);
            }

            return [$agency, $user];
        });

        [$agency, $user] = $result;

        $this->info('آژانس ساخته شد: '.$agency->name.' (شناسه '.$agency->id.')');
        $this->info('مدیر آژانس ساخته شد: '.$user->name.' (شناسه '.$user->id.'، موبایل '.$user->phone.')');
        $this->comment('ورود با همین شماره موبایل و رمز عبور انجام می‌شود.');
        $this->comment('امکانات و برچسب‌های پیش‌فرض برای آژانس ساخته شدند.');

        return self::SUCCESS;
    }
}