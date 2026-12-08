import { t as SeoMeta } from "./SeoMeta-B39nRLIK.js";
import { t as GlobalNavbar } from "./GlobalNavbar-C4uM6aFI.js";
import { t as BlogFooter } from "./BlogFooter-HT6-Lzqg.js";
import { t as AnimatedBorderCard } from "./AnimatedBorderCard-B7gc4jxI.js";
import { t as INITIAL_CATEGORIES } from "./mockData-Y_HfpWw3.js";
import { Link } from "@inertiajs/react";
import { jsx, jsxs } from "react/jsx-runtime";
import { useState } from "react";
import { ArrowRight, BookOpen, Building, Grid3X3, Sparkles } from "lucide-react";
//#region resources/js/Pages/Category/Index.jsx
var categoryImages = {
	"coaching-institutes": "https://images.unsplash.com/photo-1523240795612-9a054b0db644?w=800&auto=format&fit=crop&q=80",
	"coaching": "https://images.unsplash.com/photo-1523240795612-9a054b0db644?w=800&auto=format&fit=crop&q=80",
	"education": "https://images.unsplash.com/photo-1509062522246-3755977927d7?w=800&auto=format&fit=crop&q=80",
	"colleges": "https://images.unsplash.com/photo-1541339907198-e08756dedf3f?w=800&auto=format&fit=crop&q=80",
	"hostels-libraries": "https://images.unsplash.com/photo-1522771739844-6a9f6d5f14af?w=800&auto=format&fit=crop&q=80",
	"hospitals": "https://images.unsplash.com/photo-1519494026892-80bbd2d6fd0d?w=800&auto=format&fit=crop&q=80"
};
var defaultImages = [
	"https://images.unsplash.com/photo-1555066931-4365d14bab8c?w=800&auto=format&fit=crop&q=80",
	"https://images.unsplash.com/photo-1498050108023-c5249f4df085?w=800&auto=format&fit=crop&q=80",
	"https://images.unsplash.com/photo-1461749280684-dccba630e2f6?w=800&auto=format&fit=crop&q=80",
	"https://images.unsplash.com/photo-1504384308090-c894fdcc538d?w=800&auto=format&fit=crop&q=80"
];
var getCategoryImageByWord = (name) => {
	if (!name) return defaultImages[0];
	const n = name.toLowerCase();
	if (n.includes("ai") || n.includes("tech") || n.includes("software")) return "https://images.unsplash.com/photo-1620712943543-bcc4688e7485?w=800&auto=format&fit=crop&q=80";
	if (n.includes("ecommerce") || n.includes("shop") || n.includes("store")) return "/uploads/background.webp";
	if (n.includes("health") || n.includes("hospital") || n.includes("medical")) return "https://images.unsplash.com/photo-1519494026892-80bbd2d6fd0d?w=800&auto=format&fit=crop&q=80";
	if (n.includes("host") || n.includes("server") || n.includes("cloud")) return "https://images.unsplash.com/photo-1558494949-ef010cbdcc31?w=800&auto=format&fit=crop&q=80";
	if (n.includes("coach") || n.includes("educat") || n.includes("school") || n.includes("learn")) return "https://images.unsplash.com/photo-1523240795612-9a054b0db644?w=800&auto=format&fit=crop&q=80";
	if (n.includes("hotel") || n.includes("travel") || n.includes("tour")) return "https://images.unsplash.com/photo-1566073771259-6a8506099945?w=800&auto=format&fit=crop&q=80";
	if (n.includes("financ") || n.includes("money") || n.includes("bank")) return "https://images.unsplash.com/photo-1559526324-4b87b5e36e44?w=800&auto=format&fit=crop&q=80";
	if (n.includes("design") || n.includes("art") || n.includes("creat")) return "https://images.unsplash.com/photo-1561070791-2526d30994b5?w=800&auto=format&fit=crop&q=80";
	if (n.includes("food") || n.includes("restaurant") || n.includes("cafe")) return "https://images.unsplash.com/photo-1517248135467-4c7edcad34c4?w=800&auto=format&fit=crop&q=80";
	if (n.includes("music") || n.includes("audio")) return "https://images.unsplash.com/photo-1511379938547-c1f69419868d?w=800&auto=format&fit=crop&q=80";
	let hash = 0;
	for (let i = 0; i < n.length; i++) hash = n.charCodeAt(i) + ((hash << 5) - hash);
	const fallbacks = [
		"https://images.unsplash.com/photo-1555066931-4365d14bab8c?w=800&auto=format&fit=crop&q=80",
		"https://images.unsplash.com/photo-1498050108023-c5249f4df085?w=800&auto=format&fit=crop&q=80",
		"https://images.unsplash.com/photo-1461749280684-dccba630e2f6?w=800&auto=format&fit=crop&q=80",
		"https://images.unsplash.com/photo-1504384308090-c894fdcc538d?w=800&auto=format&fit=crop&q=80",
		"https://images.unsplash.com/photo-1517694712202-14dd9538aa97?w=800&auto=format&fit=crop&q=80",
		"https://images.unsplash.com/photo-1522071820081-009f0129c71c?w=800&auto=format&fit=crop&q=80",
		"/uploads/background.webp"
	];
	return fallbacks[Math.abs(hash) % fallbacks.length];
};
function CategoryIndex({ categories = [], businessCategories = [], meta }) {
	const instituteCategories = businessCategories && businessCategories.length > 0 ? businessCategories : INITIAL_CATEGORIES;
	const [activeTab, setActiveTab] = useState(categories.length > 0 ? "blog" : "reviews");
	return /* @__PURE__ */ jsxs("div", {
		className: "bg-slate-50 dark:bg-zinc-950 min-h-screen text-slate-900 dark:text-white font-sans selection:bg-amber-500/30 relative flex flex-col transition-colors duration-300",
		children: [
			/* @__PURE__ */ jsx(SeoMeta, { meta }),
			/* @__PURE__ */ jsx(GlobalNavbar, {}),
			/* @__PURE__ */ jsx("section", {
				className: "relative pt-4 md:pt-6 pb-12 px-4 sm:px-6 lg:px-8 z-10 text-center",
				children: /* @__PURE__ */ jsxs("div", {
					className: "max-w-3xl mx-auto flex flex-col items-center",
					children: [
						/* @__PURE__ */ jsxs("div", {
							className: "inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-slate-100 dark:bg-zinc-800 border border-slate-200 dark:border-zinc-700 text-slate-600 dark:text-zinc-300 text-xs font-bold tracking-widest uppercase mb-6 shadow-sm",
							children: [/* @__PURE__ */ jsx(Grid3X3, { className: "w-4 h-4 text-amber-500" }), "Directory & Topics"]
						}),
						/* @__PURE__ */ jsxs("h1", {
							className: "text-4xl sm:text-5xl md:text-6xl font-extrabold tracking-tight mb-6 leading-tight text-slate-900 dark:text-white",
							children: ["Explore ", /* @__PURE__ */ jsx("span", {
								className: "text-amber-500",
								children: "Categories"
							})]
						}),
						/* @__PURE__ */ jsx("p", {
							className: "text-lg text-slate-600 dark:text-zinc-400 max-w-2xl mx-auto leading-relaxed",
							children: "Discover insightful articles, verified coaching institutes, and expert guidance organized perfectly by topic."
						})
					]
				})
			}),
			/* @__PURE__ */ jsx("main", {
				className: "flex-grow pb-24 px-4 sm:px-6 lg:px-8 z-10 relative",
				children: /* @__PURE__ */ jsxs("div", {
					className: "max-w-7xl mx-auto",
					children: [/* @__PURE__ */ jsx("div", {
						className: "flex justify-center mb-12",
						children: /* @__PURE__ */ jsxs("div", {
							className: "flex flex-wrap gap-4",
							children: [/* @__PURE__ */ jsx("button", {
								onClick: () => setActiveTab("blog"),
								className: `flex items-center gap-2.5 px-7 py-3 rounded-full font-bold text-sm transition-all relative overflow-hidden group ${activeTab === "blog" ? "bg-amber-500 text-slate-950 shadow-md shadow-amber-500/20 border border-amber-500 outline-none focus:outline-none ring-0" : "bg-white dark:bg-zinc-900 text-slate-600 dark:text-zinc-300 hover:bg-slate-50 dark:hover:bg-zinc-800 border border-slate-200 dark:border-zinc-800 shadow-sm"}`,
								children: /* @__PURE__ */ jsxs("span", {
									className: "relative z-10 flex items-center gap-2.5",
									children: [/* @__PURE__ */ jsx(BookOpen, { size: 18 }), " Blog Categories"]
								})
							}), /* @__PURE__ */ jsx("button", {
								onClick: () => setActiveTab("reviews"),
								className: `flex items-center gap-2.5 px-7 py-3 rounded-full font-bold text-sm transition-all relative overflow-hidden group ${activeTab === "reviews" ? "bg-amber-500 text-slate-950 shadow-md shadow-amber-500/20 border border-amber-500 outline-none focus:outline-none ring-0" : "bg-white dark:bg-zinc-900 text-slate-600 dark:text-zinc-300 hover:bg-slate-50 dark:hover:bg-zinc-800 border border-slate-200 dark:border-zinc-800 shadow-sm"}`,
								children: /* @__PURE__ */ jsxs("span", {
									className: "relative z-10 flex items-center gap-2.5",
									children: [/* @__PURE__ */ jsx(Building, { size: 18 }), " Institute Categories"]
								})
							})]
						})
					}), /* @__PURE__ */ jsxs("div", {
						className: "grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 xl:gap-8",
						children: [activeTab === "blog" && (categories.length > 0 ? categories.map((category) => /* @__PURE__ */ jsx(AnimatedBorderCard, {
							containerClassName: "h-full flex flex-col",
							className: "flex flex-col h-full w-full",
							children: /* @__PURE__ */ jsxs(Link, {
								href: (typeof window !== "undefined" && window.BASE_PATH ? window.BASE_PATH : "") + `/category/${category.slug}`,
								className: "flex flex-col h-full w-full",
								children: [/* @__PURE__ */ jsx("div", {
									className: "relative h-48 w-full overflow-hidden shrink-0",
									children: /* @__PURE__ */ jsx("img", {
										src: category.image || getCategoryImageByWord(category.name),
										alt: category.name,
										className: "w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
									})
								}), /* @__PURE__ */ jsxs("div", {
									className: "p-6 flex-1 flex flex-col justify-between",
									children: [/* @__PURE__ */ jsxs("div", { children: [/* @__PURE__ */ jsxs("div", {
										className: "flex items-center gap-3 mb-4",
										children: [/* @__PURE__ */ jsx("div", {
											className: "w-10 h-10 rounded-xl bg-amber-100 dark:bg-amber-900/30 flex items-center justify-center border border-amber-200 dark:border-amber-800/50 shrink-0",
											children: /* @__PURE__ */ jsx(BookOpen, { className: "w-5 h-5 text-amber-600 dark:text-amber-400" })
										}), /* @__PURE__ */ jsx("h3", {
											className: "font-extrabold text-slate-900 dark:text-white text-lg group-hover:text-amber-600 dark:group-hover:text-amber-400 transition-colors",
											children: category.name
										})]
									}), category.description && /* @__PURE__ */ jsx("p", {
										className: "text-sm text-slate-500 dark:text-zinc-400 line-clamp-3 leading-relaxed font-medium mb-4",
										children: category.description
									})] }), /* @__PURE__ */ jsxs("div", {
										className: "flex items-center justify-between text-sm font-semibold text-slate-500 dark:text-zinc-400 group-hover:text-amber-600 dark:group-hover:text-amber-400 transition-colors pt-4 border-t border-slate-100 dark:border-zinc-800",
										children: [/* @__PURE__ */ jsx("span", { children: "Browse Articles" }), /* @__PURE__ */ jsx(ArrowRight, { className: "w-4 h-4 group-hover:translate-x-1 transition-transform" })]
									})]
								})]
							})
						}, category.id || category.slug)) : /* @__PURE__ */ jsxs("div", {
							className: "col-span-full bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-2xl p-12 text-center",
							children: [
								/* @__PURE__ */ jsx("h2", {
									className: "text-xl font-bold text-slate-900 dark:text-white mb-2",
									children: "No blog categories yet"
								}),
								/* @__PURE__ */ jsx("p", {
									className: "text-sm text-slate-500 dark:text-zinc-400 mb-6",
									children: "Switch to Institute Categories or browse our verified coaching directory."
								}),
								/* @__PURE__ */ jsx("button", {
									type: "button",
									onClick: () => setActiveTab("reviews"),
									className: "btn-amber h-10 px-6 rounded-full text-sm",
									children: "View Institute Categories"
								})
							]
						})), activeTab === "reviews" && instituteCategories.map((category, index) => {
							const imageSrc = categoryImages[category.slug] || getCategoryImageByWord(category.name);
							return /* @__PURE__ */ jsx(AnimatedBorderCard, {
								containerClassName: "h-full flex flex-col",
								className: "flex flex-col h-full w-full",
								children: /* @__PURE__ */ jsxs(Link, {
									href: (typeof window !== "undefined" && window.BASE_PATH ? window.BASE_PATH : "") + `/business/${category.slug}`,
									className: "flex flex-col h-full w-full",
									children: [/* @__PURE__ */ jsx("div", {
										className: "relative h-48 w-full overflow-hidden shrink-0",
										children: /* @__PURE__ */ jsx("img", {
											src: imageSrc,
											alt: category.name,
											className: "w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
										})
									}), /* @__PURE__ */ jsxs("div", {
										className: "p-6 flex-1 flex flex-col justify-between",
										children: [/* @__PURE__ */ jsxs("div", { children: [
											/* @__PURE__ */ jsx("div", {
												className: "w-12 h-12 rounded-xl bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center mb-4 border border-blue-200 dark:border-blue-800/50 group-hover:scale-110 transition-transform shrink-0",
												children: /* @__PURE__ */ jsx(Sparkles, { className: "w-6 h-6 text-blue-600 dark:text-blue-400" })
											}),
											/* @__PURE__ */ jsx("h3", {
												className: "font-extrabold text-slate-900 dark:text-white text-xl group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors mb-2",
												children: category.name
											}),
											category.description && /* @__PURE__ */ jsx("p", {
												className: "text-sm text-slate-500 dark:text-zinc-400 line-clamp-3 leading-relaxed font-medium mb-4",
												children: category.description
											})
										] }), /* @__PURE__ */ jsxs("div", {
											className: "flex items-center justify-between text-sm font-bold text-slate-500 dark:text-zinc-400 group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors pt-4 border-t border-slate-100 dark:border-zinc-800",
											children: [/* @__PURE__ */ jsx("span", { children: "Explore Institutes" }), /* @__PURE__ */ jsx(ArrowRight, { className: "w-4 h-4 group-hover:translate-x-1 transition-transform" })]
										})]
									})]
								})
							}, category.id || category.slug);
						})]
					})]
				})
			}),
			/* @__PURE__ */ jsx("div", {
				className: "z-10 relative",
				children: /* @__PURE__ */ jsx(BlogFooter, {})
			})
		]
	});
}
//#endregion
export { CategoryIndex as default };
