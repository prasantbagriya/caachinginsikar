import { t as ApplicationLogo } from "./ApplicationLogo-BLhD_Ngm.js";
import { Link } from "@inertiajs/react";
import { jsx, jsxs } from "react/jsx-runtime";
//#region resources/js/Components/PrimaryButton.jsx
function PrimaryButton({ className = "", disabled, children, ...props }) {
	return /* @__PURE__ */ jsx("button", {
		...props,
		className: `inline-flex items-center rounded-md border border-transparent bg-gray-800 px-4 py-2 text-xs font-semibold uppercase tracking-widest text-white transition duration-150 ease-in-out hover:bg-gray-700 focus:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 active:bg-gray-900 ${disabled && "opacity-25"} ` + className,
		disabled,
		children
	});
}
//#endregion
//#region resources/js/Layouts/GuestLayout.jsx
function GuestLayout({ children }) {
	return /* @__PURE__ */ jsxs("div", {
		className: "flex min-h-screen flex-col items-center bg-gray-100 pt-6 sm:justify-center sm:pt-0",
		children: [/* @__PURE__ */ jsx("div", { children: /* @__PURE__ */ jsx(Link, {
			href: (typeof window !== "undefined" && window.BASE_PATH ? window.BASE_PATH : "") + "/",
			children: /* @__PURE__ */ jsx(ApplicationLogo, { className: "h-20 w-20 fill-current text-gray-500" })
		}) }), /* @__PURE__ */ jsx("div", {
			className: "mt-6 w-full overflow-hidden bg-white px-6 py-4 shadow-md sm:max-w-md sm:rounded-lg",
			children
		})]
	});
}
//#endregion
export { PrimaryButton as n, GuestLayout as t };
