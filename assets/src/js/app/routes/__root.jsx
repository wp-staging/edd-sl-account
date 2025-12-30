import { Outlet } from '@tanstack/react-router';
import { Layout } from '../components/Layout';

export function RootRoute() {
  return (
    <Layout>
      <Outlet />
    </Layout>
  );
}

