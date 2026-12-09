import { Redirect } from 'expo-router';
import { useAuth } from '@/lib/auth';
import { homeHrefForRole } from '@/lib/roles';
import { LoadingState, Screen } from '@/components/ui';

export default function Index() {
  const { user, bootstrapping, mustChangePassword } = useAuth();

  if (bootstrapping) {
    return (
      <Screen variant="full">
        <LoadingState />
      </Screen>
    );
  }

  if (!user) {
    return <Redirect href="/(auth)/login" />;
  }

  if (mustChangePassword) {
    return <Redirect href="/(auth)/force-password" />;
  }

  return <Redirect href={homeHrefForRole(user.role)} />;
}
