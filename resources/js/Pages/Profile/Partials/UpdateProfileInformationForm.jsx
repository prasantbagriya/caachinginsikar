import InputError from '@/Components/InputError';
import InputLabel from '@/Components/InputLabel';
import TextInput from '@/Components/TextInput';
import { Transition } from '@headlessui/react';
import { Link, useForm, usePage } from '@inertiajs/react';

export default function UpdateProfileInformation({
    mustVerifyEmail,
    status,
    className = '',
}) {
    const user = usePage().props.auth.user;

    const { data, setData, patch, errors, processing, recentlySuccessful } =
        useForm({
            name: user.name,
            username: user.username || '',
            email: user.email,
            flair: user.flair || '',
            bio: user.bio || '',
        });

    const submit = (e) => {
        e.preventDefault();

        patch(route('profile.update'));
    };

    return (
        <section className={className}>
            <header>
                <h2 className="text-lg font-bold text-slate-900 dark:text-white">
                    Profile Information
                </h2>

                <p className="mt-1 text-sm text-slate-600 dark:text-zinc-400">
                    Update your account's profile information and email address.
                </p>
            </header>

            <form onSubmit={submit} className="mt-6 space-y-6">
                <div>
                    <InputLabel htmlFor="name" value="Name" className="text-slate-900 dark:text-white" />

                    <TextInput
                        id="name"
                        className="mt-1 block w-full bg-white dark:bg-zinc-950 border-slate-300 dark:border-zinc-700 text-slate-900 dark:text-white focus:border-blue-600 focus:ring-blue-600"
                        value={data.name}
                        onChange={(e) => setData('name', e.target.value)}
                        required
                        isFocused
                        autoComplete="name"
                    />

                    <InputError className="mt-2" message={errors.name} />
                </div>

                <div>
                    <InputLabel htmlFor="username" value="Username" className="text-slate-900 dark:text-white" />

                    <TextInput
                        id="username"
                        className="mt-1 block w-full bg-white dark:bg-zinc-950 border-slate-300 dark:border-zinc-700 text-slate-900 dark:text-white focus:border-blue-600 focus:ring-blue-600"
                        value={data.username}
                        onChange={(e) => setData('username', e.target.value)}
                    />

                    <InputError className="mt-2" message={errors.username} />
                </div>

                <div>
                    <InputLabel htmlFor="email" value="Email" className="text-slate-900 dark:text-white" />

                    <TextInput
                        id="email"
                        type="email"
                        className="mt-1 block w-full bg-white dark:bg-zinc-950 border-slate-300 dark:border-zinc-700 text-slate-900 dark:text-white focus:border-blue-600 focus:ring-blue-600"
                        value={data.email}
                        onChange={(e) => setData('email', e.target.value)}
                        required
                        autoComplete="username"
                    />

                    <InputError className="mt-2" message={errors.email} />
                </div>

                <div>
                    <InputLabel htmlFor="bio" value="Bio" className="text-slate-900 dark:text-white" />

                    <textarea
                        id="bio"
                        className="mt-1 block w-full bg-white dark:bg-zinc-950 border-slate-300 dark:border-zinc-700 text-slate-900 dark:text-white focus:border-blue-600 focus:ring-blue-600 rounded-md shadow-sm min-h-[100px]"
                        value={data.bio}
                        onChange={(e) => setData('bio', e.target.value)}
                        placeholder="Tell us a little bit about yourself..."
                    ></textarea>

                    <InputError className="mt-2" message={errors.bio} />
                </div>

                <div>
                    <InputLabel htmlFor="flair" value="User Flair (Optional)" className="text-slate-900 dark:text-white" />

                    <TextInput
                        id="flair"
                        type="text"
                        className="mt-1 block w-full bg-white dark:bg-zinc-950 border-slate-300 dark:border-zinc-700 text-slate-900 dark:text-white focus:border-blue-600 focus:ring-blue-600"
                        value={data.flair}
                        onChange={(e) => setData('flair', e.target.value)}
                        placeholder="e.g. JEE Aspirant, Mentor, Alumni"
                    />

                    <InputError className="mt-2" message={errors.flair} />
                </div>

                {mustVerifyEmail && user.email_verified_at === null && (
                    <div>
                        <p className="mt-2 text-sm text-slate-900 dark:text-white">
                            Your email address is unverified.
                            <Link
                                href={route('verification.send')}
                                method="post"
                                as="button"
                                className="rounded-md text-sm text-blue-600 hover:text-blue-700 dark:text-blue-400 focus:outline-none"
                            >
                                Click here to re-send the verification email.
                            </Link>
                        </p>

                        {status === 'verification-link-sent' && (
                            <div className="mt-2 text-sm font-medium text-emerald-600 dark:text-emerald-400">
                                A new verification link has been sent to your
                                email address.
                            </div>
                        )}
                    </div>
                )}

                <div className="flex items-center gap-4">
                    <button 
                        disabled={processing}
                        className="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 focus:bg-blue-700 active:bg-blue-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition ease-in-out duration-150 disabled:opacity-50"
                    >
                        Save
                    </button>

                    <Transition
                        show={recentlySuccessful}
                        enter="transition ease-in-out"
                        enterFrom="opacity-0"
                        leave="transition ease-in-out"
                        leaveTo="opacity-0"
                    >
                        <div className="flex items-center gap-3">
                            <span className="text-sm font-semibold text-emerald-600 dark:text-emerald-400">
                                Saved.
                            </span>
                            {(data.username || user.username) && (
                                <Link
                                    href={`/u/${data.username || user.username}`}
                                    className="text-sm font-bold text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300 underline"
                                >
                                    View Profile &rarr;
                                </Link>
                            )}
                        </div>
                    </Transition>
                </div>
            </form>
        </section>
    );
}
