import { Category } from '../types';

// Default fallback categories tailored for CoachingsinSikar when database categories are unavailable.
export const INITIAL_CATEGORIES: Category[] = [
  {
    id: 'cat-coaching',
    name: 'Coaching & Institutes',
    slug: 'coaching-institutes',
    iconName: 'GraduationCap',
    description: 'Premier IIT-JEE, NEET-UG, NDA, CA, and Foundation coaching institutes in Sikar.',
    businessCount: 0,
    subcategories: ['IIT-JEE Coaching', 'NEET Medical Prep', 'Pre-Foundation & Olympiad', 'NDA & Defence'],
  },
  {
    id: 'cat-education',
    name: 'Schools & Academies',
    slug: 'education',
    iconName: 'Building',
    description: 'Top CBSE, RBSE, English Medium, and residential boarding schools in Sikar.',
    businessCount: 0,
    subcategories: ['CBSE Senior Secondary', 'RBSE Schools', 'Day Boarding Schools', 'Integrated Schools'],
  },
  {
    id: 'cat-hostels',
    name: 'Hostels & Libraries',
    slug: 'hostels-libraries',
    iconName: 'Building',
    description: 'Verified student hostels, PGs, and study libraries near coaching hubs in Sikar.',
    businessCount: 0,
    subcategories: ['Boys Hostels', 'Girls Hostels', 'Study Libraries', 'Piprali & Nawalgarh Road'],
  },
  {
    id: 'cat-colleges',
    name: 'Colleges & Universities',
    slug: 'colleges',
    iconName: 'GraduationCap',
    description: 'Degree colleges, medical colleges, engineering institutes, and higher education options in Sikar.',
    businessCount: 0,
    subcategories: ['Engineering Colleges', 'Medical Colleges', 'Degree Colleges', 'Law & Commerce'],
  },
  {
    id: 'cat-healthcare',
    name: 'Hospitals & Clinics',
    slug: 'hospitals',
    iconName: 'Hospital',
    description: 'Medical centers, student clinics, pharmacies, and health services in Sikar.',
    businessCount: 0,
    subcategories: ['Student Health Clinics', 'Emergency Care', 'Diagnostic Labs', 'Medical Stores'],
  },
];
