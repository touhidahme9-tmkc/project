<?php

namespace Database\Seeders;

use App\Models\AcademicClass;
use App\Models\AcademicSession;
use App\Models\AppNotification;
use App\Models\Batch;
use App\Models\Chapter;
use App\Models\Course;
use App\Models\Exam;
use App\Models\ExamAssignment;
use App\Models\ExamQuestion;
use App\Models\ExamSection;
use App\Models\ExamSetting;
use App\Models\Examiner;
use App\Models\GradeScale;
use App\Models\Institution;
use App\Models\InstitutionSetting;
use App\Models\Question;
use App\Models\QuestionOption;
use App\Models\QuestionVersion;
use App\Models\Role;
use App\Models\Section;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\StudentGroup;
use App\Models\Subject;
use App\Models\Topic;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $superRole = Role::where('slug', 'super_admin')->firstOrFail();
            $instAdminRole = Role::where('slug', 'institution_admin')->firstOrFail();
            $examinerRole = Role::where('slug', 'examiner')->firstOrFail();
            $invigilatorRole = Role::where('slug', 'invigilator')->firstOrFail();
            $studentRole = Role::where('slug', 'student')->firstOrFail();

            // 1. Super Admin
            $superAdmin = User::updateOrCreate(
                ['email' => 'superadmin@exampulse.io'],
                [
                    'institution_id' => null,
                    'name' => 'Platform Super Admin',
                    'password' => 'Password@123',
                    'status' => 'active',
                    'email_verified_at' => now(),
                ]
            );
            $superAdmin->roles()->syncWithoutDetaching([$superRole->id]);

            // 2. Demo Institution
            $institution = Institution::updateOrCreate(
                ['code' => 'APEX01'],
                [
                    'name' => 'Apex Institute of Technology & Sciences',
                    'email' => 'admin@apex.edu',
                    'phone' => '+1-555-0199',
                    'address' => '420 Innovation Parkway, Suite 300',
                    'primary_color' => '#4F46E5',
                    'status' => 'active',
                    'subscription_plan' => 'enterprise',
                ]
            );

            InstitutionSetting::updateOrCreate(
                ['institution_id' => $institution->id],
                [
                    'timezone' => 'Asia/Kolkata',
                    'allow_student_registration' => true,
                    'report_signatory_name' => 'Dr. Elena Vance',
                    'report_signatory_title' => 'Controller of Examinations',
                ]
            );

            GradeScale::updateOrCreate(
                ['institution_id' => $institution->id, 'name' => 'Standard University Scale'],
                [
                    'is_default' => true,
                    'ranges' => [
                        ['min' => 90, 'max' => 100, 'grade' => 'A+', 'remarks' => 'Outstanding'],
                        ['min' => 80, 'max' => 89.99, 'grade' => 'A', 'remarks' => 'Excellent'],
                        ['min' => 70, 'max' => 79.99, 'grade' => 'B+', 'remarks' => 'Very Good'],
                        ['min' => 60, 'max' => 69.99, 'grade' => 'B', 'remarks' => 'Good'],
                        ['min' => 40, 'max' => 59.99, 'grade' => 'C', 'remarks' => 'Pass'],
                        ['min' => 0, 'max' => 39.99, 'grade' => 'F', 'remarks' => 'Needs Improvement'],
                    ],
                ]
            );

            // 3. Institution Admin, Examiner, Invigilator
            $instAdmin = User::updateOrCreate(
                ['email' => 'admin@apex.edu'],
                [
                    'institution_id' => $institution->id,
                    'name' => 'Dr. Elena Vance',
                    'password' => 'Password@123',
                    'status' => 'active',
                    'email_verified_at' => now(),
                ]
            );
            $instAdmin->roles()->syncWithoutDetaching([$instAdminRole->id]);

            $examinerUser = User::updateOrCreate(
                ['email' => 'examiner@apex.edu'],
                [
                    'institution_id' => $institution->id,
                    'name' => 'Prof. Marcus Sterling',
                    'password' => 'Password@123',
                    'status' => 'active',
                    'email_verified_at' => now(),
                ]
            );
            $examinerUser->roles()->syncWithoutDetaching([$examinerRole->id]);
            Examiner::updateOrCreate(
                ['user_id' => $examinerUser->id],
                [
                    'institution_id' => $institution->id,
                    'employee_code' => 'EXM-101',
                    'department' => 'Computer Science',
                    'designation' => 'Associate Professor',
                    'qualification' => 'Ph.D. Computer Science',
                ]
            );

            $invigilatorUser = User::updateOrCreate(
                ['email' => 'invigilator@apex.edu'],
                [
                    'institution_id' => $institution->id,
                    'name' => 'Sarah Jenkins',
                    'password' => 'Password@123',
                    'status' => 'active',
                    'email_verified_at' => now(),
                ]
            );
            $invigilatorUser->roles()->syncWithoutDetaching([$invigilatorRole->id]);

            // 4. Academics
            $session = AcademicSession::updateOrCreate(
                ['institution_id' => $institution->id, 'name' => '2026-2027 Academic Year'],
                ['start_date' => '2026-07-01', 'end_date' => '2027-06-30', 'is_current' => true]
            );

            $course = Course::updateOrCreate(
                ['institution_id' => $institution->id, 'code' => 'BCS'],
                ['name' => 'B.Sc. Computer Science', 'description' => 'Undergraduate Computer Science Program', 'is_active' => true]
            );

            $class = AcademicClass::updateOrCreate(
                ['institution_id' => $institution->id, 'course_id' => $course->id, 'name' => 'Semester 4'],
                ['code' => 'SEM4']
            );

            $batch = Batch::updateOrCreate(
                ['institution_id' => $institution->id, 'class_id' => $class->id, 'name' => '2026 Morning Batch'],
                ['academic_session_id' => $session->id, 'code' => 'B2026-M']
            );

            $section = Section::updateOrCreate(
                ['institution_id' => $institution->id, 'batch_id' => $batch->id, 'name' => 'Section A']
            );

            $subject = Subject::updateOrCreate(
                ['institution_id' => $institution->id, 'code' => 'CS401'],
                ['course_id' => $course->id, 'name' => 'Data Structures & Algorithms', 'description' => 'Core algorithms and complexity analysis']
            );

            $chapter = Chapter::updateOrCreate(
                ['institution_id' => $institution->id, 'subject_id' => $subject->id, 'name' => 'Trees & Graphs'],
                ['sort_order' => 1]
            );

            $topic = Topic::updateOrCreate(
                ['institution_id' => $institution->id, 'chapter_id' => $chapter->id, 'name' => 'Binary Search Trees'],
                ['sort_order' => 1]
            );

            $group = StudentGroup::updateOrCreate(
                ['institution_id' => $institution->id, 'name' => 'Honors Track 2026'],
                ['description' => 'Advanced competitive programming cohort']
            );

            // 5. Students
            $demoStudents = [
                ['name' => 'Aarav Sharma', 'email' => 'student@apex.edu', 'code' => 'STU-1001', 'roll' => 'CS26-001'],
                ['name' => 'Maya Lin', 'email' => 'maya.lin@apex.edu', 'code' => 'STU-1002', 'roll' => 'CS26-002'],
                ['name' => 'Liam OConnor', 'email' => 'liam.oconnor@apex.edu', 'code' => 'STU-1003', 'roll' => 'CS26-003'],
            ];

            foreach ($demoStudents as $idx => $sData) {
                $stuUser = User::updateOrCreate(
                    ['email' => $sData['email']],
                    [
                        'institution_id' => $institution->id,
                        'name' => $sData['name'],
                        'password' => 'Password@123',
                        'status' => 'active',
                        'email_verified_at' => now(),
                    ]
                );
                $stuUser->roles()->syncWithoutDetaching([$studentRole->id]);

                $student = Student::updateOrCreate(
                    ['institution_id' => $institution->id, 'student_code' => $sData['code']],
                    [
                        'user_id' => $stuUser->id,
                        'roll_number' => $sData['roll'],
                        'admission_number' => 'ADM-2026-' . (100 + $idx),
                    ]
                );

                StudentEnrollment::updateOrCreate(
                    ['institution_id' => $institution->id, 'student_id' => $student->id, 'batch_id' => $batch->id],
                    [
                        'academic_session_id' => $session->id,
                        'course_id' => $course->id,
                        'class_id' => $class->id,
                        'section_id' => $section->id,
                        'status' => 'active',
                    ]
                );

                if ($idx === 0) {
                    $group->students()->syncWithoutDetaching([$student->id]);
                    AppNotification::firstOrCreate(
                        ['user_id' => $stuUser->id, 'event_type' => 'exam.scheduled'],
                        [
                            'institution_id' => $institution->id,
                            'title' => 'Mid-Term Examination Scheduled',
                            'body' => 'Data Structures & Algorithms Mid-Term is now available for your batch.',
                        ]
                    );
                }
            }

            // 6. Sample Questions (Multiple Types)
            if (Question::where('institution_id', $institution->id)->count() === 0) {
                $sampleQuestions = [
                    [
                        'type' => 'single_mcq',
                        'difficulty' => 'easy',
                        'title' => 'BST Search Complexity',
                        'content' => 'What is the average-case time complexity of searching for an element in a balanced Binary Search Tree with n nodes?',
                        'equation_latex' => 'T(n) = O(\log n)',
                        'max_marks' => 2,
                        'negative_marks' => 0.5,
                        'explanation' => 'A balanced BST halves the search space at each comparison, resulting in O(log n) average time.',
                        'options' => [
                            ['key' => 'A', 'content' => 'O(1)', 'is_correct' => false],
                            ['key' => 'B', 'content' => 'O(log n)', 'is_correct' => true],
                            ['key' => 'C', 'content' => 'O(n)', 'is_correct' => false],
                            ['key' => 'D', 'content' => 'O(n log n)', 'is_correct' => false],
                        ],
                    ],
                    [
                        'type' => 'multiple_mcq',
                        'difficulty' => 'medium',
                        'title' => 'Graph Traversal Properties',
                        'content' => 'Which of the following statements are true about Breadth-First Search (BFS) on an unweighted graph?',
                        'max_marks' => 4,
                        'negative_marks' => 1,
                        'explanation' => 'BFS uses a FIFO queue and finds shortest paths in unweighted graphs.',
                        'options' => [
                            ['key' => 'A', 'content' => 'Uses a Queue data structure', 'is_correct' => true],
                            ['key' => 'B', 'content' => 'Finds shortest path in unweighted graphs', 'is_correct' => true],
                            ['key' => 'C', 'content' => 'Always uses a Stack data structure', 'is_correct' => false],
                            ['key' => 'D', 'content' => 'Time complexity is O(V + E) with adjacency lists', 'is_correct' => true],
                        ],
                    ],
                    [
                        'type' => 'true_false',
                        'difficulty' => 'easy',
                        'title' => 'Inorder Traversal of BST',
                        'content' => 'An inorder traversal of a valid Binary Search Tree always visits nodes in non-decreasing sorted order.',
                        'max_marks' => 2,
                        'negative_marks' => 0,
                        'explanation' => 'Inorder visits Left -> Root -> Right, yielding sorted order in a BST.',
                        'options' => [
                            ['key' => 'TRUE', 'content' => 'True', 'is_correct' => true],
                            ['key' => 'FALSE', 'content' => 'False', 'is_correct' => false],
                        ],
                    ],
                    [
                        'type' => 'numerical',
                        'difficulty' => 'medium',
                        'title' => 'Minimum Edges in Connected Graph',
                        'content' => 'What is the minimum number of edges required to form a connected undirected graph with 12 vertices?',
                        'max_marks' => 2,
                        'negative_marks' => 0,
                        'correct_answer' => ['value' => 11],
                        'numerical_tolerance' => 0,
                        'explanation' => 'A spanning tree of n vertices has exactly n - 1 = 11 edges.',
                    ],
                    [
                        'type' => 'long_descriptive',
                        'difficulty' => 'hard',
                        'title' => 'AVL vs Red-Black Trees',
                        'content' => 'Compare AVL trees and Red-Black trees in terms of height balance, rotation frequency during insertions/deletions, and real-world use cases.',
                        'max_marks' => 5,
                        'negative_marks' => 0,
                        'model_answer' => 'AVL trees are more strictly balanced (height <= 1.44 log n), offering faster lookups, while Red-Black trees require at most 2 rotations per insertion and are preferred in standard library maps/sets.',
                        'marking_rubric' => [
                            ['criterion' => 'Height balance comparison', 'marks' => 2],
                            ['criterion' => 'Rotation & update complexity', 'marks' => 2],
                            ['criterion' => 'Practical use cases', 'marks' => 1],
                        ],
                    ],
                ];

                $createdQuestions = [];
                foreach ($sampleQuestions as $qData) {
                    $q = Question::create([
                        'institution_id' => $institution->id,
                        'subject_id' => $subject->id,
                        'chapter_id' => $chapter->id,
                        'topic_id' => $topic->id,
                        'created_by' => $examinerUser->id,
                        'approved_by' => $instAdmin->id,
                        'question_type' => $qData['type'],
                        'difficulty' => $qData['difficulty'],
                        'status' => 'approved',
                        'current_version' => 1,
                        'content_hash' => hash('sha256', strtolower(trim($qData['content']))),
                        'approved_at' => now(),
                    ]);

                    $qv = QuestionVersion::create([
                        'question_id' => $q->id,
                        'version_number' => 1,
                        'title' => $qData['title'],
                        'content' => $qData['content'],
                        'equation_latex' => $qData['equation_latex'] ?? null,
                        'explanation' => $qData['explanation'] ?? null,
                        'model_answer' => $qData['model_answer'] ?? null,
                        'marking_rubric' => $qData['marking_rubric'] ?? null,
                        'correct_answer' => $qData['correct_answer'] ?? null,
                        'max_marks' => $qData['max_marks'],
                        'negative_marks' => $qData['negative_marks'],
                        'numerical_tolerance' => $qData['numerical_tolerance'] ?? null,
                        'created_by' => $examinerUser->id,
                    ]);

                    if (!empty($qData['options'])) {
                        foreach ($qData['options'] as $oIdx => $opt) {
                            QuestionOption::create([
                                'question_version_id' => $qv->id,
                                'option_key' => $opt['key'],
                                'content' => $opt['content'],
                                'is_correct' => $opt['is_correct'],
                                'sort_order' => $oIdx + 1,
                            ]);
                        }
                    }

                    $createdQuestions[] = [$q, $qv];
                }

                // 7. Sample Published Live Exam
                $exam = Exam::create([
                    'institution_id' => $institution->id,
                    'academic_session_id' => $session->id,
                    'subject_id' => $subject->id,
                    'created_by' => $instAdmin->id,
                    'title' => 'Data Structures & Algorithms — Mid-Term Assessment',
                    'code' => 'CS401-MT-2026',
                    'category' => 'semester_exam',
                    'description' => 'Comprehensive mid-term assessment covering Trees, Graphs, and Asymptotic Analysis.',
                    'instructions' => "1. Read each question carefully before answering.\n2. Negative marking applies to MCQ questions as indicated.\n3. Your answers are automatically saved to the server.\n4. Do not refresh or open multiple tabs during the exam.",
                    'schedule_mode' => 'flexible_duration',
                    'starts_at' => now()->subHour(),
                    'ends_at' => now()->addDays(14),
                    'duration_minutes' => 45,
                    'grace_period_minutes' => 10,
                    'timezone' => 'Asia/Kolkata',
                    'total_marks' => 15,
                    'passing_percentage' => 40,
                    'status' => 'published',
                    'published_at' => now(),
                ]);

                ExamSetting::create([
                    'exam_id' => $exam->id,
                    'max_attempts' => 2,
                    'negative_marking_enabled' => true,
                    'partial_marking_enabled' => true,
                    'randomize_questions' => false,
                    'randomize_options' => false,
                    'allow_backward_navigation' => true,
                    'allow_answer_review' => true,
                    'auto_submit_on_expiry' => true,
                    'result_visibility' => 'manual_publish',
                    'show_correct_answers_in_review' => true,
                ]);

                $secA = ExamSection::create([
                    'exam_id' => $exam->id,
                    'title' => 'Section A: Objective & Numerical',
                    'sort_order' => 1,
                    'section_marks' => 10,
                ]);

                $secB = ExamSection::create([
                    'exam_id' => $exam->id,
                    'title' => 'Section B: Descriptive Analysis',
                    'sort_order' => 2,
                    'section_marks' => 5,
                ]);

                foreach ($createdQuestions as $idx => [$q, $qv]) {
                    ExamQuestion::create([
                        'exam_id' => $exam->id,
                        'exam_section_id' => $idx < 4 ? $secA->id : $secB->id,
                        'question_id' => $q->id,
                        'question_version_id' => $qv->id,
                        'sort_order' => $idx + 1,
                        'marks' => $qv->max_marks,
                        'negative_marks' => $qv->negative_marks,
                        'is_compulsory' => true,
                    ]);
                }

                ExamAssignment::create([
                    'institution_id' => $institution->id,
                    'exam_id' => $exam->id,
                    'assignable_type' => 'batch',
                    'assignable_id' => $batch->id,
                ]);
            }
        });
    }
}
