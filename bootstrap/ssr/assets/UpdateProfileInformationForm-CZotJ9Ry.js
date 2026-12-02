import { n as InputLabel, r as InputError, t as TextInput_default } from "./TextInput-DIipsXpe.js";
import { Link, useForm, usePage } from "@inertiajs/react";
import { jsx, jsxs } from "react/jsx-runtime";
import { Transition } from "@headlessui/react";
//#region resources/js/Pages/Profile/Partials/UpdateProfileInformationForm.jsx
function UpdateProfileInformation({ mustVerifyEmail, status, className = "" }) {
	const user = usePage().props.auth.user;
	const { data, setData, patch, errors, processing, recentlySuccessful } = useForm({
		name: user.name,
		username: user.username || "",
		email: user.email,
		flair: user.flair || "",
		bio: user.bio || ""
	});
	const submit = (e) => {
		e.preventDefault();
		patch(route("profile.update"));
	};
	return /* @__PURE__ */ jsxs("section", {
		className,
		children: [/* @__PURE__ */ jsxs("header", { children: [/* @__PURE__ */ jsx("h2", {
			className: "text-lg font-bold text-slate-900 dark:text-white",
			children: "Profile Information"
		}), /* @__PURE__ */ jsx("p", {
			className: "mt-1 text-sm text-slate-600 dark:text-zinc-400",
			children: "Update your account's profile information and email address."
		})] }), /* @__PURE__ */ jsxs("form", {
			onSubmit: submit,
			className: "mt-6 space-y-6",
			children: [
				/* @__PURE__ */ jsxs("div", { children: [
					/* @__PURE__ */ jsx(InputLabel, {
						htmlFor: "name",
						value: "Name",
						className: "text-slate-900 dark:text-white"
					}),
					/* @__PURE__ */ jsx(TextInput_default, {
						id: "name",
						className: "mt-1 block w-full bg-white dark:bg-zinc-950 border-slate-300 dark:border-zinc-700 text-slate-900 dark:text-white focus:border-blue-600 focus:ring-blue-600",
						value: data.name,
						onChange: (e) => setData("name", e.target.value),
						required: true,
						isFocused: true,
						autoComplete: "name"
					}),
					/* @__PURE__ */ jsx(InputError, {
						className: "mt-2",
						message: errors.name
					})
				] }),
				/* @__PURE__ */ jsxs("div", { children: [
					/* @__PURE__ */ jsx(InputLabel, {
						htmlFor: "username",
						value: "Username",
						className: "text-slate-900 dark:text-white"
					}),
					/* @__PURE__ */ jsx(TextInput_default, {
						id: "username",
						className: "mt-1 block w-full bg-white dark:bg-zinc-950 border-slate-300 dark:border-zinc-700 text-slate-900 dark:text-white focus:border-blue-600 focus:ring-blue-600",
						value: data.username,
						onChange: (e) => setData("username", e.target.value)
					}),
					/* @__PURE__ */ jsx(InputError, {
						className: "mt-2",
						message: errors.username
					})
				] }),
				/* @__PURE__ */ jsxs("div", { children: [
					/* @__PURE__ */ jsx(InputLabel, {
						htmlFor: "email",
						value: "Email",
						className: "text-slate-900 dark:text-white"
					}),
					/* @__PURE__ */ jsx(TextInput_default, {
						id: "email",
						type: "email",
						className: "mt-1 block w-full bg-white dark:bg-zinc-950 border-slate-300 dark:border-zinc-700 text-slate-900 dark:text-white focus:border-blue-600 focus:ring-blue-600",
						value: data.email,
						onChange: (e) => setData("email", e.target.value),
						required: true,
						autoComplete: "username"
					}),
					/* @__PURE__ */ jsx(InputError, {
						className: "mt-2",
						message: errors.email
					})
				] }),
				/* @__PURE__ */ jsxs("div", { children: [
					/* @__PURE__ */ jsx(InputLabel, {
						htmlFor: "bio",
						value: "Bio",
						className: "text-slate-900 dark:text-white"
					}),
					/* @__PURE__ */ jsx("textarea", {
						id: "bio",
						className: "mt-1 block w-full bg-white dark:bg-zinc-950 border-slate-300 dark:border-zinc-700 text-slate-900 dark:text-white focus:border-blue-600 focus:ring-blue-600 rounded-md shadow-sm min-h-[100px]",
						value: data.bio,
						onChange: (e) => setData("bio", e.target.value),
						placeholder: "Tell us a little bit about yourself..."
					}),
					/* @__PURE__ */ jsx(InputError, {
						className: "mt-2",
						message: errors.bio
					})
				] }),
				/* @__PURE__ */ jsxs("div", { children: [
					/* @__PURE__ */ jsx(InputLabel, {
						htmlFor: "flair",
						value: "User Flair (Optional)",
						className: "text-slate-900 dark:text-white"
					}),
					/* @__PURE__ */ jsx(TextInput_default, {
						id: "flair",
						type: "text",
						className: "mt-1 block w-full bg-white dark:bg-zinc-950 border-slate-300 dark:border-zinc-700 text-slate-900 dark:text-white focus:border-blue-600 focus:ring-blue-600",
						value: data.flair,
						onChange: (e) => setData("flair", e.target.value),
						placeholder: "e.g. JEE Aspirant, Mentor, Alumni"
					}),
					/* @__PURE__ */ jsx(InputError, {
						className: "mt-2",
						message: errors.flair
					})
				] }),
				mustVerifyEmail && user.email_verified_at === null && /* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsxs("p", {
					className: "mt-2 text-sm text-slate-900 dark:text-white",
					children: ["Your email address is unverified.", /* @__PURE__ */ jsx(Link, {
						href: route("verification.send"),
						method: "post",
						as: "button",
						className: "rounded-md text-sm text-blue-600 hover:text-blue-700 dark:text-blue-400 focus:outline-none",
						children: "Click here to re-send the verification email."
					})]
				}), status === "verification-link-sent" && /* @__PURE__ */ jsx("div", {
					className: "mt-2 text-sm font-medium text-emerald-600 dark:text-emerald-400",
					children: "A new verification link has been sent to your email address."
				})] }),
				/* @__PURE__ */ jsxs("div", {
					className: "flex items-center gap-4",
					children: [/* @__PURE__ */ jsx("button", {
						disabled: processing,
						className: "inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-lg font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 focus:bg-blue-700 active:bg-blue-800 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:ring-offset-2 transition ease-in-out duration-150 disabled:opacity-50",
						children: "Save"
					}), /* @__PURE__ */ jsx(Transition, {
						show: recentlySuccessful,
						enter: "transition ease-in-out",
						enterFrom: "opacity-0",
						leave: "transition ease-in-out",
						leaveTo: "opacity-0",
						children: /* @__PURE__ */ jsxs("div", {
							className: "flex items-center gap-3",
							children: [/* @__PURE__ */ jsx("span", {
								className: "text-sm font-semibold text-emerald-600 dark:text-emerald-400",
								children: "Saved."
							}), (data.username || user.username) && /* @__PURE__ */ jsx(Link, {
								href: `/u/${data.username || user.username}`,
								className: "text-sm font-bold text-blue-600 hover:text-blue-700 dark:text-blue-400 dark:hover:text-blue-300 underline",
								children: "View Profile →"
							})]
						})
					})]
				})
			]
		})]
	});
}
//#endregion
export { UpdateProfileInformation as default };
