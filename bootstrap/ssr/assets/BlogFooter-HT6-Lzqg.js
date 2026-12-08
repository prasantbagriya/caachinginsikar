import { usePage } from "@inertiajs/react";
import { jsx, jsxs } from "react/jsx-runtime";
import React, { useState } from "react";
//#region resources/js/NextComponents/BrandIcons.tsx
var Instagram = (props) => /* @__PURE__ */ jsxs("svg", {
	viewBox: "0 0 24 24",
	fill: "none",
	stroke: "currentColor",
	strokeWidth: "2",
	strokeLinecap: "round",
	strokeLinejoin: "round",
	...props,
	children: [
		/* @__PURE__ */ jsx("rect", {
			x: "2",
			y: "2",
			width: "20",
			height: "20",
			rx: "5",
			ry: "5"
		}),
		/* @__PURE__ */ jsx("path", { d: "M16 11.37A4 4 0 1 1 12.63 8 4 4 0 0 1 16 11.37z" }),
		/* @__PURE__ */ jsx("line", {
			x1: "17.5",
			y1: "6.5",
			x2: "17.51",
			y2: "6.5"
		})
	]
});
var Facebook = (props) => /* @__PURE__ */ jsx("svg", {
	viewBox: "0 0 24 24",
	fill: "none",
	stroke: "currentColor",
	strokeWidth: "2",
	strokeLinecap: "round",
	strokeLinejoin: "round",
	...props,
	children: /* @__PURE__ */ jsx("path", { d: "M18 2h-3a5 5 0 0 0-5 5v3H7v4h3v8h4v-8h3l1-4h-4V7a1 1 0 0 1 1-1h3z" })
});
var Twitter = (props) => /* @__PURE__ */ jsx("svg", {
	viewBox: "0 0 24 24",
	fill: "none",
	stroke: "currentColor",
	strokeWidth: "2",
	strokeLinecap: "round",
	strokeLinejoin: "round",
	...props,
	children: /* @__PURE__ */ jsx("path", { d: "M22 4s-.7 2.1-2 3.4c1.6 10-9.4 17.3-18 11.6 2.2.1 4.4-.6 6-2C3 15.5.5 9.6 3 5c2.2 2.6 5.6 4.1 9 4-.9-4.2 4-6.6 7-3.8 1.1 0 3-1.2 3-1.2z" })
});
var Linkedin = (props) => /* @__PURE__ */ jsxs("svg", {
	viewBox: "0 0 24 24",
	fill: "none",
	stroke: "currentColor",
	strokeWidth: "2",
	strokeLinecap: "round",
	strokeLinejoin: "round",
	...props,
	children: [
		/* @__PURE__ */ jsx("path", { d: "M16 8a6 6 0 0 1 6 6v7h-4v-7a2 2 0 0 0-2-2 2 2 0 0 0-2 2v7h-4v-7a6 6 0 0 1 6-6z" }),
		/* @__PURE__ */ jsx("rect", {
			x: "2",
			y: "9",
			width: "4",
			height: "12"
		}),
		/* @__PURE__ */ jsx("circle", {
			cx: "4",
			cy: "4",
			r: "2"
		})
	]
});
var Youtube = (props) => /* @__PURE__ */ jsxs("svg", {
	viewBox: "0 0 24 24",
	fill: "none",
	stroke: "currentColor",
	strokeWidth: "2",
	strokeLinecap: "round",
	strokeLinejoin: "round",
	...props,
	children: [/* @__PURE__ */ jsx("path", { d: "M22.54 6.42a2.78 2.78 0 0 0-1.94-2C18.88 4 12 4 12 4s-6.88 0-8.6.42a2.78 2.78 0 0 0-1.94 2C1 8.14 1 12 1 12s0 3.86.46 5.58a2.78 2.78 0 0 0 1.94 2c1.72.42 8.6.42 8.6.42s6.88 0 8.6-.42a2.78 2.78 0 0 0 1.94-2C23 15.86 23 12 23 12s0-3.86-.46-5.58z" }), /* @__PURE__ */ jsx("polygon", { points: "9.75 15.02 15.5 12 9.75 8.98 9.75 15.02" })]
});
var Pinterest = (props) => /* @__PURE__ */ jsx("svg", {
	viewBox: "0 0 24 24",
	fill: "none",
	stroke: "currentColor",
	strokeWidth: "2",
	strokeLinecap: "round",
	strokeLinejoin: "round",
	...props,
	children: /* @__PURE__ */ jsx("path", { d: "M12 2C6.48 2 2 6.48 2 12c0 4.25 2.66 7.9 6.44 9.34-.1-.78-.18-2 0-2.85l1.2-5.1s-.32-.64-.32-1.58c0-1.48.86-2.58 1.93-2.58.9 0 1.34.68 1.34 1.48 0 .9-.58 2.26-.88 3.52-.26 1.05.53 1.9 1.57 1.9 1.88 0 3.32-1.98 3.32-4.85 0-2.55-1.84-4.34-4.48-4.34-3.05 0-4.84 2.3-4.84 4.65 0 .9.35 1.86.78 2.38.08.1.1.2.08.3l-.26 1.05c-.04.14-.14.17-.28.1-1.3-.6-2.12-2.5-2.12-4.02 0-3.26 2.37-6.26 6.84-6.26 3.6 0 6.38 2.56 6.38 5.97 0 3.58-2.25 6.46-5.38 6.46-1.05 0-2.04-.55-2.38-1.2l-.65 2.47c-.24.9-.66 2.03-1 2.72 1.04.3 2.15.48 3.32.48 5.52 0 10-4.48 10-10S17.52 2 12 2z" })
});
//#endregion
//#region resources/js/NextComponents/BlogFooter.tsx
function FooterCore({ global_nav: passedNav }) {
	const pathname = typeof window !== "undefined" ? window.location.pathname : "";
	const [email, setEmail] = useState("");
	const global_nav = passedNav || [];
	if (pathname?.startsWith("/blog/admin")) return null;
	const getLinkHref = (page) => {
		if (!page) return "#";
		if (page.startsWith("http://") || page.startsWith("https://")) return page;
		if (page.startsWith("/")) return page;
		const basePath = typeof window !== "undefined" && window.BASE_PATH ? window.BASE_PATH : "";
		if (page === "landing") return basePath + "/";
		return basePath + "/" + page;
	};
	const footerSections = [{
		title: "Navigation",
		links: global_nav && global_nav.length > 0 ? global_nav.filter((n) => n.show_in_footer).map((n) => ({
			label: n.name,
			page: n.url
		})) : [
			{
				label: "Home",
				page: "landing"
			},
			{
				label: "Blog",
				page: "blog"
			},
			{
				label: "About Us",
				page: "about"
			},
			{
				label: "Contact Us",
				page: "contact"
			},
			{
				label: "Explore Institutes",
				page: "business"
			}
		]
	}, {
		title: "Legal & Policies",
		links: [
			{
				label: "Privacy Policy",
				page: "privacy"
			},
			{
				label: "Editorial Policy",
				page: "editorial-policy"
			},
			{
				label: "Fact-Checking",
				page: "fact-checking-policy"
			},
			{
				label: "Terms & Conditions",
				page: "terms"
			}
		]
	}];
	return /* @__PURE__ */ jsxs("footer", {
		className: "relative bg-slate-900 text-slate-300 pt-10 pb-10 overflow-hidden w-full border-t border-slate-800",
		children: [
			/* @__PURE__ */ jsx("div", { className: "absolute top-0 inset-x-0 h-1 bg-gradient-to-r from-blue-600 via-amber-500 to-blue-600" }),
			/* @__PURE__ */ jsx("div", { className: "absolute top-0 left-1/2 -translate-x-1/2 w-3/4 h-32 bg-blue-500/10 blur-[100px] rounded-full pointer-events-none" }),
			/* @__PURE__ */ jsxs("div", {
				className: "w-full max-w-7xl mx-auto relative z-10 px-5",
				children: [/* @__PURE__ */ jsxs("div", {
					className: "grid grid-cols-2 md:grid-cols-2 lg:grid-cols-5 gap-y-10 gap-x-6 lg:gap-12 mb-16",
					children: [
						/* @__PURE__ */ jsxs("div", {
							className: "col-span-2 md:col-span-2 lg:col-span-2 space-y-8",
							children: [
								/* @__PURE__ */ jsxs("a", {
									href: getLinkHref("landing"),
									className: "flex items-center space-x-3 group cursor-pointer no-underline",
									children: [/* @__PURE__ */ jsx("div", {
										className: "w-12 h-12 bg-white rounded-xl flex items-center justify-center shadow-lg group-hover:scale-105 transition-transform overflow-hidden p-1",
										children: /* @__PURE__ */ jsx("img", {
											loading: "lazy",
											decoding: "async",
											fetchPriority: "low",
											src: (typeof window !== "undefined" && window.BASE_PATH ? window.BASE_PATH : "") + "/uploads/logo.webp",
											alt: "Coaching Sikar Logo",
											width: "32",
											height: "32",
											className: "w-full h-full object-contain"
										})
									}), /* @__PURE__ */ jsx("span", {
										className: "text-3xl font-extrabold text-white tracking-tight bg-clip-text text-transparent bg-gradient-to-r from-white to-slate-400",
										children: "Coaching Sikar"
									})]
								}),
								/* @__PURE__ */ jsx("p", {
									className: "text-slate-200 text-sm leading-relaxed max-w-sm",
									children: "Your ultimate guide to finding the best coaching institutes. Explore, compare, and make the right choice for your future."
								}),
								/* @__PURE__ */ jsx("div", {
									className: "flex flex-wrap gap-2.5 sm:gap-3",
									children: [
										{
											Icon: Facebook,
											label: "Facebook",
											url: "https://www.facebook.com/coachingsinsikar"
										},
										{
											Icon: Twitter,
											label: "X (Twitter)",
											url: "https://x.com/coachingsinsikar"
										},
										{
											Icon: Instagram,
											label: "Instagram",
											url: "https://www.instagram.com/coachingsinsikar"
										},
										{
											Icon: Youtube,
											label: "YouTube",
											url: "https://www.youtube.com/@coachingsinsikar"
										},
										{
											Icon: Linkedin,
											label: "LinkedIn",
											url: "https://www.linkedin.com/company/coachingsinsikar"
										},
										{
											Icon: Pinterest,
											label: "Pinterest",
											url: "https://pin.it/3kdqaG0KN"
										}
									].map(({ Icon, label, url }, i) => /* @__PURE__ */ jsx("a", {
										href: url,
										target: "_blank",
										rel: "noopener noreferrer",
										"aria-label": `Visit our ${label} page`,
										className: "w-10 h-10 rounded-full bg-slate-800 border border-slate-700 flex items-center justify-center text-slate-300 hover:text-white hover:bg-blue-600 hover:border-blue-500 transition-all duration-300 shadow-sm hover:shadow-blue-500/20 hover:-translate-y-1",
										children: /* @__PURE__ */ jsx(Icon, { className: "w-4 h-4" })
									}, i))
								})
							]
						}),
						footerSections.map((section) => {
							return /* @__PURE__ */ jsxs("div", {
								className: "col-span-1 md:col-span-1 lg:col-span-1",
								children: [/* @__PURE__ */ jsxs("h3", {
									className: "text-sm font-bold text-white uppercase tracking-wider mb-6 flex items-center gap-2",
									children: [/* @__PURE__ */ jsx("span", { className: "w-2 h-2 rounded-full bg-amber-500 inline-block" }), section.title]
								}), /* @__PURE__ */ jsx("ul", {
									className: "space-y-4 m-0 p-0",
									style: { listStyle: "none" },
									children: section.links.map((link) => {
										return /* @__PURE__ */ jsx("li", {
											className: "m-0 p-0 flex",
											children: /* @__PURE__ */ jsxs("a", {
												href: getLinkHref(link.page),
												className: "text-sm text-slate-100 hover:text-white hover:translate-x-2 transition-all duration-300 text-left bg-transparent border-none p-0 cursor-pointer flex items-center group outline-none focus:outline-none ring-0 no-underline",
												children: [/* @__PURE__ */ jsx("span", {
													className: "opacity-0 group-hover:opacity-100 text-blue-500 mr-2 transition-opacity",
													children: "›"
												}), link.label]
											})
										}, link.label);
									})
								})]
							}, section.title);
						}),
						/* @__PURE__ */ jsxs("div", {
							className: "col-span-2 md:col-span-2 lg:col-span-1",
							children: [/* @__PURE__ */ jsxs("h3", {
								className: "text-sm font-bold text-white uppercase tracking-wider mb-6 flex items-center gap-2",
								children: [/* @__PURE__ */ jsx("span", { className: "w-2 h-2 rounded-full bg-blue-500 inline-block" }), "Stay Updated"]
							}), /* @__PURE__ */ jsxs("div", {
								className: "space-y-4",
								children: [/* @__PURE__ */ jsx("p", {
									className: "text-sm text-slate-200 leading-relaxed m-0",
									children: "Get the latest educational updates and coaching news delivered to your inbox."
								}), /* @__PURE__ */ jsx("form", {
									className: "relative group m-0 mt-4",
									onSubmit: async (e) => {
										e.preventDefault();
										if (!email) return;
										try {
											const basePath = typeof window !== "undefined" && window.BASE_PATH ? window.BASE_PATH : "";
											const csrfToken = document.querySelector("meta[name=\"csrf-token\"]")?.getAttribute("content");
											const res = await fetch(`${basePath}/api/inquiries/collect`, {
												method: "POST",
												credentials: "same-origin",
												headers: {
													"Content-Type": "application/json",
													"Accept": "application/json",
													"X-Requested-With": "XMLHttpRequest",
													...csrfToken ? { "X-CSRF-TOKEN": csrfToken } : {}
												},
												body: JSON.stringify({
													email,
													source: "footer_newsletter",
													type: "newsletter"
												})
											});
											if (res.ok) {
												alert("Successfully joined our newsletter!");
												setEmail("");
											} else {
												const errData = await res.json().catch(() => ({}));
												alert(errData?.message || "Please enter a valid email address.");
											}
										} catch (err) {
											console.error(err);
										}
									},
									children: /* @__PURE__ */ jsxs("div", {
										className: "flex items-center bg-slate-800/50 border border-slate-700 rounded-xl p-1.5 focus-within:border-blue-500 focus-within:ring-1 focus-within:ring-blue-500 transition-all",
										children: [/* @__PURE__ */ jsx("input", {
											type: "email",
											"aria-label": "Email address for newsletter",
											placeholder: "Enter your email",
											className: "flex-1 min-w-0 bg-transparent border-none outline-none focus:outline-none focus:ring-0 text-sm text-white px-3 py-2 placeholder:text-slate-400 w-full",
											value: email,
											onChange: (e) => setEmail(e.target.value)
										}), /* @__PURE__ */ jsx("button", {
											className: "bg-blue-600 text-white px-5 py-2 rounded-full font-semibold text-sm hover:bg-blue-700 transition-colors border-none cursor-pointer shadow-md hover:shadow-blue-600/30 outline-none focus:outline-none ring-0 shrink-0",
											type: "submit",
											children: "Join"
										})]
									})
								})]
							})]
						})
					]
				}), /* @__PURE__ */ jsxs("div", {
					className: "pt-8 border-t border-slate-800 flex flex-col md:flex-row justify-between items-center gap-4 pr-14 md:pr-0",
					children: [/* @__PURE__ */ jsxs("p", {
						className: "text-sm text-slate-200 font-medium m-0",
						children: [
							"© ",
							(/* @__PURE__ */ new Date()).getFullYear(),
							" Coaching Sikar. All rights reserved."
						]
					}), /* @__PURE__ */ jsx("div", {
						className: "flex items-center gap-6",
						children: /* @__PURE__ */ jsxs("div", {
							className: "flex items-center gap-2 text-sm text-slate-100 bg-slate-800 px-3 py-1.5 rounded-full border border-slate-700",
							children: [/* @__PURE__ */ jsx("div", { className: "w-2 h-2 rounded-full bg-emerald-500 shadow-[0_0_8px_rgba(16,185,129,0.8)] animate-pulse" }), "All Systems Normal"]
						})
					})]
				})]
			})
		]
	});
}
function InertiaFooterWrapper(props) {
	let inertiaNav = [];
	try {
		const page = usePage();
		if (page?.props?.global_nav) inertiaNav = page.props.global_nav;
	} catch {}
	return /* @__PURE__ */ jsx(FooterCore, { global_nav: props.global_nav !== void 0 && props.global_nav !== null ? props.global_nav : inertiaNav });
}
var SafeFooterBoundary = class extends React.Component {
	constructor(props) {
		super(props);
		this.state = { hasError: false };
	}
	static getDerivedStateFromError() {
		return { hasError: true };
	}
	componentDidCatch() {}
	render() {
		if (this.state.hasError) return /* @__PURE__ */ jsx(FooterCore, { global_nav: this.props.fallbackNav });
		return this.props.children;
	}
};
function BlogFooter(props) {
	if (props.isStandalone || props.global_nav !== void 0 && props.global_nav !== null || typeof window !== "undefined" && document.getElementById("home-app") && !document.getElementById("app")) return /* @__PURE__ */ jsx(FooterCore, { global_nav: props.global_nav });
	return /* @__PURE__ */ jsx(SafeFooterBoundary, {
		fallbackNav: props.global_nav,
		children: /* @__PURE__ */ jsx(InertiaFooterWrapper, { global_nav: props.global_nav })
	});
}
//#endregion
export { BlogFooter as t };
