import AppLayout from '@/Layouts/AppLayout';

export default function Page(props) {
    return (
        <AppLayout title="TwoFactorChallenge">
            <pre className="text-xs overflow-auto">{JSON.stringify(props, null, 2)}</pre>
        </AppLayout>
    );
}
