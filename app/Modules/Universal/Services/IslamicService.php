<?php

namespace App\Modules\Universal\Services;

use App\Modules\Admission\Models\Student;
use App\Modules\Core\Support\TenantContext;
use App\Modules\Universal\Models\QuranProgress;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class IslamicService
{
    public const TOTAL_SURAHS = 114;

    public function __construct(
        protected TenantContext $tenantContext,
    ) {}

    /**
     * Full 114 Surahs list (surah_no => Surah Name).
     *
     * @return array<int, string>
     */
    public static function getSurahList(): array
    {
        return [
            1 => 'Al-Fatihah', 2 => 'Al-Baqarah', 3 => 'Ali Imran', 4 => 'An-Nisa', 5 => 'Al-Maidah',
            6 => 'Al-Anam', 7 => 'Al-Araf', 8 => 'Al-Anfal', 9 => 'At-Tawbah', 10 => 'Yunus',
            11 => 'Hud', 12 => 'Yusuf', 13 => 'Ar-Rad', 14 => 'Ibrahim', 15 => 'Al-Hijr',
            16 => 'An-Nahl', 17 => 'Al-Isra', 18 => 'Al-Kahf', 19 => 'Maryam', 20 => 'Taha',
            21 => 'Al-Anbiya', 22 => 'Al-Hajj', 23 => 'Al-Muminun', 24 => 'An-Nur', 25 => 'Al-Furqan',
            26 => 'Ash-Shuara', 27 => 'An-Naml', 28 => 'Al-Qasas', 29 => 'Al-Ankabut', 30 => 'Ar-Rum',
            31 => 'Luqman', 32 => 'As-Sajdah', 33 => 'Al-Ahzab', 34 => 'Saba', 35 => 'Fatir',
            36 => 'Ya-Sin', 37 => 'As-Saffat', 38 => 'Sad', 39 => 'Az-Zumar', 40 => 'Ghafir',
            41 => 'Fussilat', 42 => 'Ash-Shura', 43 => 'Az-Zukhruf', 44 => 'Ad-Dukhan', 45 => 'Al-Jathiyah',
            46 => 'Al-Ahqaf', 47 => 'Muhammad', 48 => 'Al-Fath', 49 => 'Al-Hujurat', 50 => 'Qaf',
            51 => 'Adh-Dhariyat', 52 => 'At-Tur', 53 => 'An-Najm', 54 => 'Al-Qamar', 55 => 'Ar-Rahman',
            56 => 'Al-Waqiah', 57 => 'Al-Hadid', 58 => 'Al-Mujadila', 59 => 'Al-Hashr', 60 => 'Al-Mumtahanah',
            61 => 'As-Saf', 62 => 'Al-Jumuah', 63 => 'Al-Munafiqun', 64 => 'At-Taghabun', 65 => 'At-Talaq',
            66 => 'At-Tahrim', 67 => 'Al-Mulk', 68 => 'Al-Qalam', 69 => 'Al-Haqqah', 70 => 'Al-Maarij',
            71 => 'Nuh', 72 => 'Al-Jinn', 73 => 'Al-Muzzammil', 74 => 'Al-Muddaththir', 75 => 'Al-Qiyamah',
            76 => 'Al-Insan', 77 => 'Al-Mursalat', 78 => 'An-Naba', 79 => 'An-Naziat', 80 => 'Abasa',
            81 => 'At-Takwir', 82 => 'Al-Infitar', 83 => 'Al-Mutaffifin', 84 => 'Al-Inshiqaq', 85 => 'Al-Buruj',
            86 => 'At-Tariq', 87 => 'Al-Ala', 88 => 'Al-Ghashiyah', 89 => 'Al-Fajr', 90 => 'Al-Balad',
            91 => 'Ash-Shams', 92 => 'Al-Layl', 93 => 'Ad-Duhaa', 94 => 'Ash-Sharh', 95 => 'At-Tin',
            96 => 'Al-Alaq', 97 => 'Al-Qadr', 98 => 'Al-Bayyinah', 99 => 'Az-Zalzalah', 100 => 'Al-Adiyat',
            101 => 'Al-Qariah', 102 => 'At-Takathur', 103 => 'Al-Asr', 104 => 'Al-Humazah', 105 => 'Al-Fil',
            106 => 'Quraysh', 107 => 'Al-Maun', 108 => 'Al-Kawthar', 109 => 'Al-Kafirun', 110 => 'An-Nasr',
            111 => 'Al-Masad', 112 => 'Al-Ikhlas', 113 => 'Al-Falaq', 114 => 'An-Nas',
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     *
     * @throws ValidationException
     */
    public function recordQuranProgress(array $data): QuranProgress
    {
        $student = Student::query()->withoutSchoolScope()->findOrFail((int) $data['student_id']);
        $schoolId = (int) ($data['school_id'] ?? $student->school_id);
        $surahNo = (int) $data['surah_no'];

        $surahs = self::getSurahList();
        if (! isset($surahs[$surahNo])) {
            throw ValidationException::withMessages([
                'surah_no' => ['Surah number must be between 1 and 114.'],
            ]);
        }

        $status = strtolower((string) ($data['status'] ?? 'memorizing'));

        return QuranProgress::query()->forSchool($schoolId)->create([
            'school_id' => $schoolId,
            'student_id' => $student->getKey(),
            'surah_no' => $surahNo,
            'surah_name' => $data['surah_name'] ?? $surahs[$surahNo],
            'ayah_from' => max(1, (int) ($data['ayah_from'] ?? 1)),
            'ayah_to' => max(1, (int) ($data['ayah_to'] ?? 1)),
            'status' => $status,
            'memorized_at' => $status === 'memorized' ? ($data['memorized_at'] ?? now()) : null,
            'teacher_id' => $data['teacher_id'] ?? Auth::id(),
        ]);
    }

    /**
     * @return array{memorized_surahs: int, total_surahs: int, percentage: float}
     */
    public function getMemorizationProgress(int $studentId): array
    {
        $student = Student::query()->withoutSchoolScope()->findOrFail($studentId);

        $memorizedCount = QuranProgress::query()
            ->forSchool((int) $student->school_id)
            ->where('student_id', $studentId)
            ->where('status', 'memorized')
            ->distinct('surah_no')
            ->count('surah_no');

        return [
            'memorized_surahs' => $memorizedCount,
            'total_surahs' => self::TOTAL_SURAHS,
            'percentage' => round(($memorizedCount / self::TOTAL_SURAHS) * 100, 2),
        ];
    }
}
