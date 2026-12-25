<?php

namespace App\Http\Controllers;

class AdminController extends Controller
{
    public function dashboard()
    {
        return view('admin.dashboard', [
            'educationCount' => 2,
            'experienceCount' => 2,
            'publicationCount' => 3,
            'teachingCount' => 2,
            'studentCount' => 3,
            'otherCount' => 2,
            'messageCount' => 4,
            'evaluationCount' => 5,
        ]);
    }

    public function home()
    {
        $profile = (object) [
            'name' => 'Teacher Name',
            'position' => 'Associate Professor',
            'phone' => '+998 90 123 45 67',
            'student_email' => 'teacher@example.com',
            'research_email' => 'research@example.com',
            'university_email' => 'teacher@university.uz',
            'short_intro' => 'Short information about the teacher and research interests.',
        ];

        return view('admin.home.edit', compact('profile'));
    }

    /*
    |--------------------------------------------------------------------------
    | Education, Experience, Publications, Teaching,
    | Students va Others uchun umumiy preview metodlari
    |--------------------------------------------------------------------------
    */

    public function resourceIndex(string $section)
    {
        $config = $this->sectionData($section);

        return view(
            "admin.{$section}.index",
            [
                $config['plural'] => collect([
                    $config['record']
                ])
            ]
        );
    }

    public function resourceCreate(string $section)
    {
        $this->sectionData($section);

        return view("admin.{$section}.create");
    }

    public function resourceEdit(string $section, int $id)
    {
        $config = $this->sectionData($section);

        $record = clone $config['record'];
        $record->id = $id;

        return view(
            "admin.{$section}.edit",
            [
                $config['singular'] => $record
            ]
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Messages
    |--------------------------------------------------------------------------
    */

    public function messages()
    {
        $messages = collect([
            $this->messageSample(1),
            $this->messageSample(2),
        ]);

        return view('admin.messages.index', compact('messages'));
    }

    public function messageShow(int $id)
    {
        $message = $this->messageSample($id);

        return view(
            'admin.messages.show',
            compact('message')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Website Evaluations
    |--------------------------------------------------------------------------
    */

    public function evaluations()
    {
        $evaluations = collect([
            $this->evaluationSample(1),
            $this->evaluationSample(2),
        ]);

        return view(
            'admin.evaluations.index',
            compact('evaluations')
        );
    }

    public function evaluationShow(int $id)
    {
        $evaluation = $this->evaluationSample($id);

        return view(
            'admin.evaluations.show',
            compact('evaluation')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Namunaviy ma'lumotlar
    |--------------------------------------------------------------------------
    */

    private function sectionData(string $section): array
    {
        $data = [

            'education' => [
                'singular' => 'education',
                'plural' => 'educations',
                'record' => (object) [
                    'id' => 1,
                    'level' => 'PhD',
                    'institution' => 'Samarkand State University',
                    'speciality' => 'Information Technologies',
                    'start_year' => 2020,
                    'end_year' => 2023,
                    'description' => 'Doctoral education information.',
                ],
            ],

            'experience' => [
                'singular' => 'experience',
                'plural' => 'experiences',
                'record' => (object) [
                    'id' => 1,
                    'category' => 'main',
                    'organization' => 'Samarkand State University',
                    'position' => 'Associate Professor',
                    'start_date' => '2022-09-01',
                    'end_date' => '2026-11-01',
                    'description' => 'Professional experience information.',
                ],
            ],

            'publications' => [
                'singular' => 'publication',
                'plural' => 'publications',
                'record' => (object) [
                    'id' => 1,
                    'category' => 'scopus_journal',
                    'title' => 'Sample scientific publication',
                    'authors' => 'A. Author, B. Author',
                    'source' => 'International Journal',
                    'year' => 2026,
                    'url' => 'https://example.com',
                    'description' => 'Publication description.',
                ],
            ],

            'teaching' => [
                'singular' => 'teaching',
                'plural' => 'teachings',
                'record' => (object) [
                    'id' => 1,
                    'category' => 'main',
                    'subject_name' => 'Web Frameworks for Information Systems',
                    'academic_year' => '2026/2027',
                    'description' => 'Teaching information.',
                ],
            ],

            'students' => [
                'singular' => 'student',
                'plural' => 'students',
                'record' => (object) [
                    'id' => 1,
                    'category' => 'bachelor',
                    'name' => 'Student Name',
                    'topic' => 'Development of a Web Information System',
                    'year' => 2026,
                    'description' => 'Student research information.',
                ],
            ],

            'others' => [
                'singular' => 'other',
                'plural' => 'others',
                'record' => (object) [
                    'id' => 1,
                    'category' => 'achievement',
                    'title' => 'Sample Achievement',
                    'event_date' => '2026-10-15',
                    'description' => 'Additional portfolio information.',
                ],
            ],
        ];

        abort_unless(
            array_key_exists($section, $data),
            404
        );

        return $data[$section];
    }

    private function messageSample(int $id)
    {
        return (object) [
            'id' => $id,
            'name' => 'Ali',
            'surname' => 'Valiyev',
            'relationship' => 'Student',
            'email' => 'ali@example.com',
            'social_media_type' => 'Telegram',
            'social_media_url' => 'https://t.me/example',
            'phone' => '+998 90 123 45 67',
            'message' => 'This is a sample message.',
            'photo' => 'message-photos/sample.jpg',
            'attachment' => 'message-files/sample.pdf',
            'created_at' => '2026-11-02 15:30:00',
        ];
    }

    private function evaluationSample(int $id)
    {
        return (object) [
            'id' => $id,
            'name' => 'Website Visitor',
            'contact_information' => 'visitor@example.com',
            'photo' => 'evaluation-photos/sample.jpg',
            'user_level' => 'teacher',
            'evaluation_sections' => [
                'content',
                'design',
                'functionality'
            ],
            'feedback' => 'The website is informative and easy to use.',
            'content_rating' => 5,
            'design_rating' => 4,
            'functionality_rating' => 5,
        ];
    }
}