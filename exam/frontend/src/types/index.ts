export type RoleSlug =
  | 'super_admin'
  | 'institution_admin'
  | 'examiner'
  | 'student'
  | 'invigilator';

export interface Permission {
  id: number;
  name: string;
  slug: string;
  module: string;
  description?: string;
}

export interface Role {
  id: number;
  name: string;
  slug: RoleSlug | string;
  description?: string;
  is_system: boolean;
  permissions?: Permission[];
}

export interface Institution {
  id: number;
  name: string;
  code: string;
  email?: string;
  phone?: string;
  address?: string;
  logo_url?: string;
  primary_color?: string;
  status: 'active' | 'suspended' | 'pending';
  subscription_plan?: string;
  created_at: string;
  settings?: {
    timezone?: string;
    allow_student_registration?: boolean;
    require_admin_2fa?: boolean;
    report_signatory_name?: string;
    report_signatory_title?: string;
  };
}

export interface StudentProfile {
  id: number;
  student_code: string;
  roll_number?: string;
  admission_number?: string;
  institution_id: number;
  course_id?: number;
  class_id?: number;
  batch_id?: number;
  section_id?: number;
}

export interface User {
  id: number;
  institution_id: number | null;
  name: string;
  email: string;
  phone?: string;
  avatar_url?: string;
  status: 'active' | 'suspended' | 'pending';
  two_factor_enabled: boolean;
  roles: Role[];
  permissions: string[];
  institution?: Institution | null;
  student?: StudentProfile | null;
}

export type QuestionType =
  | 'single_mcq'
  | 'multiple_mcq'
  | 'true_false'
  | 'fill_blank'
  | 'short_answer'
  | 'long_descriptive'
  | 'numerical'
  | 'match_following'
  | 'image_based'
  | 'passage_based'
  | 'assertion_reason'
  | 'file_upload';

export type DifficultyLevel = 'easy' | 'medium' | 'hard' | 'expert';
