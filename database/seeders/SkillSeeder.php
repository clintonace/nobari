<?php

namespace Database\Seeders;

use App\Models\Skill;
use Illuminate\Database\Seeder;

/**
 * Starter list of approved skills, suggested on the registration form.
 * Safe to run again: existing skills are left as they are.
 */
class SkillSeeder extends Seeder
{
    public const SKILLS = [
        // Data processing & management
        'Data Entry', 'Data Cleaning', 'Data Migration', 'Data Quality', 'Master Data Management',
        'Data Governance', 'ETL', 'SQL', 'MySQL', 'PostgreSQL', 'Microsoft SQL Server', 'Oracle',
        'Excel', 'Google Sheets', 'SAP', 'Salesforce', 'GDPR',
        // Data analysis
        'Data Analysis', 'Data Visualisation', 'Power BI', 'Tableau', 'Looker Studio', 'Qlik',
        'Statistics', 'Python', 'R', 'pandas', 'DAX', 'Reporting', 'Dashboards',
        // Digital solutions
        'Process Automation', 'Power Automate', 'Power Apps', 'SharePoint', 'Microsoft 365',
        'JavaScript', 'PHP', 'Laravel', 'HTML', 'CSS', 'Web Development', 'APIs', 'Git',
        'Project Management', 'Agile', 'Scrum', 'Jira', 'Business Analysis',
        // AI
        'Machine Learning', 'Deep Learning', 'Natural Language Processing', 'Prompt Engineering',
        'LLMs', 'Computer Vision', 'TensorFlow', 'PyTorch', 'scikit-learn', 'Data Labelling',
        // Cloud
        'Azure', 'AWS', 'Google Cloud', 'Databricks', 'Snowflake',
        // Languages
        'German', 'English',
    ];

    public function run(): void
    {
        foreach (self::SKILLS as $name) {
            Skill::firstOrCreate(['slug' => Skill::slugFor($name)], ['name' => $name, 'is_approved' => true]);
        }
    }
}
