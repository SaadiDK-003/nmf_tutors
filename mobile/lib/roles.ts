export type AppRole = 'student' | 'teacher' | 'admin';

export function isAppRole(role: string | null | undefined): role is AppRole {
  return role === 'student' || role === 'teacher' || role === 'admin';
}

export function homeHrefForRole(role: string | null | undefined): string {
  switch (role) {
    case 'teacher':
      return '/(teacher)';
    case 'admin':
      return '/(admin)';
    default:
      return '/(tabs)';
  }
}

export function alertsHrefForRole(role: string | null | undefined): string {
  switch (role) {
    case 'teacher':
      return '/(teacher)/notifications';
    case 'admin':
      return '/(admin)/notifications';
    default:
      return '/(tabs)/notifications';
  }
}

export function roleLabel(role: string | null | undefined): string {
  switch (role) {
    case 'teacher':
      return 'Teacher';
    case 'admin':
      return 'Admin';
    case 'student':
      return 'Student';
    default:
      return 'User';
  }
}
