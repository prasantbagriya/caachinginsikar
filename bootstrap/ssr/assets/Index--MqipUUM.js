import { t as SeoMeta } from "./SeoMeta-B39nRLIK.js";
import { t as GlobalNavbar } from "./GlobalNavbar-C4uM6aFI.js";
import { t as BlogFooter } from "./BlogFooter-HT6-Lzqg.js";
import { t as INITIAL_CATEGORIES } from "./mockData-Y_HfpWw3.js";
import { HeroSection } from "./HeroSection-aL2XIfb9.js";
import { CategoryGrid } from "./CategoryGrid-DZLaknX_.js";
import { BusinessCard } from "./BusinessCard-BG7Cs8Uk.js";
import { Link, router } from "@inertiajs/react";
import { Fragment, jsx, jsxs } from "react/jsx-runtime";
import React, { Suspense, useEffect, useMemo, useState } from "react";
import { ChevronDown, Grid3X3, MessageSquare } from "lucide-react";
//#region resources/js/Pages/Reviews/Index.tsx
/**
* @license
* SPDX-License-Identifier: Apache-2.0
*/
var BusinessProfileView = React.lazy(() => import("./BusinessProfileView-CgY0KjXw.js").then((module) => ({ default: module.BusinessProfileView })));
var SubmitReviewModal = React.lazy(() => import("./SubmitReviewModal-CndMmpcR.js").then((module) => ({ default: module.SubmitReviewModal })));
var AiSearchModal = React.lazy(() => import("./AiSearchModal-XXDNlCFr.js").then((module) => ({ default: module.AiSearchModal })));
var csrfHeaders = () => {
	const token = document.querySelector("meta[name=\"csrf-token\"]")?.getAttribute("content");
	return token ? { "X-CSRF-TOKEN": token } : {};
};
var ReviewsFAQ = ({ business }) => {
	const [openIndex, setOpenIndex] = useState(0);
	const faqs = business?.faqs && business.faqs.length > 0 ? business.faqs : [
		{
			question: "How are businesses verified on this platform?",
			answer: "Every business listed goes through our editorial verification process. We cross-check business registration details, customer invoices, and use AI fraud detection to assign a Trust Score from 0–100. Only genuine businesses with real customer interactions make it to our catalog."
		},
		{
			question: "Can I trust the reviews on this platform?",
			answer: "Yes. Our reviews are submitted by verified users who have actually interacted with the business. We use AI-powered review analysis to detect fake or biased reviews and remove them before they're published."
		},
		{
			question: "How do I write a review for a business?",
			answer: "Simply search for the business, visit its profile page, and click 'Write a Review'. You'll need to be logged in. Rate the business across multiple dimensions and share your experience in detail — the more specific, the more helpful."
		},
		{
			question: "How can a business owner manage their listing?",
			answer: "Business owners can claim their listing by creating an account and verifying ownership. Once verified, you can update your business information, respond to reviews, add photos, and access your Business Dashboard for analytics."
		},
		{
			question: "What does the Trust Score mean?",
			answer: "The Trust Score (0–100) is our proprietary rating that combines verified review scores, AI fraud analysis, editorial assessments, and customer invoice data. A score above 80 indicates a highly trustworthy and well-performing business."
		}
	];
	if (faqs.length === 0) return null;
	return /* @__PURE__ */ jsxs("section", {
		className: "py-16 bg-slate-50 dark:bg-zinc-950 border-t border-slate-200 dark:border-zinc-800/60 relative overflow-hidden",
		children: [/* @__PURE__ */ jsxs("div", {
			className: "absolute top-0 left-0 w-full h-full overflow-hidden pointer-events-none",
			children: [/* @__PURE__ */ jsx("div", { className: "absolute -top-24 -right-24 w-96 h-96 bg-blue-100 dark:bg-blue-900/20 rounded-full mix-blend-multiply dark:mix-blend-normal filter blur-3xl opacity-40 animate-blob" }), /* @__PURE__ */ jsx("div", { className: "absolute top-48 -left-24 w-72 h-72 bg-amber-100 dark:bg-amber-900/20 rounded-full mix-blend-multiply dark:mix-blend-normal filter blur-3xl opacity-40 animate-blob animation-delay-2000" })]
		}), /* @__PURE__ */ jsx("div", {
			className: "max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10",
			children: /* @__PURE__ */ jsxs("div", {
				className: "grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-8 items-start",
				children: [/* @__PURE__ */ jsx("div", {
					className: "lg:col-span-5 lg:sticky lg:top-32 space-y-8",
					children: /* @__PURE__ */ jsxs("div", { children: [
						/* @__PURE__ */ jsxs("div", {
							className: "inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-blue-100/50 dark:bg-blue-500/10 border border-blue-200 dark:border-blue-500/20 text-blue-700 dark:text-blue-400 text-xs font-bold tracking-wider mb-6",
							children: [/* @__PURE__ */ jsx(MessageSquare, { className: "w-4 h-4" }), " Got Questions?"]
						}),
						/* @__PURE__ */ jsxs("h2", {
							className: "text-3xl md:text-5xl font-extrabold text-slate-900 dark:text-white mb-6 tracking-tight leading-tight",
							children: ["Frequently Asked ", /* @__PURE__ */ jsx("span", {
								className: "text-blue-500",
								children: "Questions"
							})]
						}),
						/* @__PURE__ */ jsx("p", {
							className: "text-slate-600 dark:text-zinc-400 text-base md:text-lg leading-relaxed",
							children: business?.faqs && business.faqs.length > 0 ? `Answers to common questions about ${business.name} and their services.` : `Everything you need to know about our verified business directory, reviews, and Trust Scores.`
						})
					] })
				}), /* @__PURE__ */ jsx("div", {
					className: "lg:col-span-7 space-y-2.5",
					children: faqs.map((faq, index) => {
						const isOpen = openIndex === index;
						return /* @__PURE__ */ jsxs("div", {
							className: `group border rounded-2xl overflow-hidden transition-all duration-500 ${isOpen ? "bg-white dark:bg-zinc-900 shadow-xl shadow-blue-900/5 border-blue-200 dark:border-blue-500/30 ring-1 ring-blue-100 dark:ring-blue-500/20" : "bg-white/60 dark:bg-zinc-900/60 border-slate-200 dark:border-zinc-800 hover:border-blue-300 dark:hover:border-blue-500/40 hover:bg-white dark:hover:bg-zinc-900 backdrop-blur-sm"}`,
							children: [/* @__PURE__ */ jsxs("button", {
								className: "w-full px-4 py-3 md:px-4 md:py-3.5 flex items-center justify-between text-left focus:outline-none focus:ring-0 ring-0 border-none bg-transparent cursor-pointer",
								onClick: () => setOpenIndex(isOpen ? null : index),
								"aria-expanded": isOpen,
								children: [/* @__PURE__ */ jsx("span", {
									className: `font-medium text-[15px] sm:text-[16px] pr-4 transition-colors duration-300 ${isOpen ? "text-blue-600 dark:text-blue-400" : "text-slate-800 dark:text-white group-hover:text-blue-600 dark:group-hover:text-blue-400"}`,
									children: faq.question
								}), /* @__PURE__ */ jsx("div", {
									className: `flex-shrink-0 w-10 h-10 rounded-full flex items-center justify-center transition-all duration-500 ${isOpen ? "bg-blue-600 text-white rotate-180 shadow-md shadow-blue-600/20" : "bg-slate-100 dark:bg-zinc-800 text-slate-500 dark:text-zinc-400 group-hover:bg-blue-50 dark:group-hover:bg-blue-500/10 group-hover:text-blue-500"}`,
									children: /* @__PURE__ */ jsx(ChevronDown, { className: "w-5 h-5" })
								})]
							}), /* @__PURE__ */ jsx("div", {
								className: `overflow-hidden transition-all duration-500 ease-in-out ${isOpen ? "max-h-96 opacity-100" : "max-h-0 opacity-0"}`,
								children: /* @__PURE__ */ jsxs("div", {
									className: "px-4 pb-3 md:px-4 md:pb-4",
									children: [/* @__PURE__ */ jsx("div", { className: "w-full h-px bg-slate-200 dark:bg-zinc-700 mb-2" }), /* @__PURE__ */ jsx("p", {
										className: "text-slate-600 dark:text-zinc-400 leading-relaxed text-[14px] sm:text-[15px] m-0",
										children: faq.answer
									})]
								})
							})]
						}, index);
					})
				})]
			})
		})]
	});
};
function App({ initialView = "home", initialCategorySlug = "all", businessData = null, initialReviews = [], initialBusinesses = [], initialCategories = [] }) {
	const [activeView, setActiveView] = useState(initialView);
	const [selectedCategorySlug, setSelectedCategorySlug] = useState(initialCategorySlug);
	const [selectedBusinessSlug, setSelectedBusinessSlug] = useState(businessData ? businessData.slug : null);
	const [viewedBusiness, setViewedBusiness] = useState(businessData);
	const [showSearchModal, setShowSearchModal] = useState(false);
	const [showWriteReviewModal, setShowWriteReviewModal] = useState(false);
	const [preselectedBusinessId, setPreselectedBusinessId] = useState(void 0);
	const [actionFeedback, setActionFeedback] = useState(null);
	const showFeedback = (type, message) => {
		setActionFeedback({
			type,
			message
		});
		setTimeout(() => {
			setActionFeedback((prev) => prev?.message === message ? null : prev);
		}, 5e3);
	};
	const categories = useMemo(() => {
		if (initialCategories && initialCategories.length > 0) return initialCategories.map((c, i) => ({
			id: c.id || `db-cat-${i}`,
			name: c.name,
			slug: c.slug,
			iconName: c.iconName || "GraduationCap",
			description: c.description || `Explore verified coaching institutes and schools in ${c.name}.`,
			businessCount: c.businessCount || 0,
			subcategories: c.subcategories || []
		}));
		return INITIAL_CATEGORIES;
	}, [initialCategories]);
	const [businesses, setBusinesses] = useState(initialBusinesses || []);
	const [currentReviews, setCurrentReviews] = useState(initialReviews || []);
	const fetchBusinesses = async () => {
		try {
			const data = await (await fetch("/api/businesses", { headers: { "Accept": "application/json" } })).json();
			if (Array.isArray(data)) setBusinesses(data);
			else console.error("Expected array, got:", data);
		} catch (err) {
			console.error("Error fetching businesses:", err);
		}
	};
	const fetchReviewsForBusiness = async (slugOrId) => {
		try {
			const data = await (await fetch(`/api/businesses/${slugOrId}/reviews`, { headers: { "Accept": "application/json" } })).json();
			if (Array.isArray(data)) setCurrentReviews(data);
		} catch (err) {
			console.error("Error fetching reviews:", err);
		}
	};
	useEffect(() => {
		if (businesses.length === 0) fetchBusinesses();
	}, [activeView]);
	useEffect(() => {
		setActiveView(initialView);
		setSelectedCategorySlug(initialCategorySlug);
		setSelectedBusinessSlug(businessData ? businessData.slug : null);
		setViewedBusiness(businessData);
		setCurrentReviews(initialReviews || []);
		if (initialBusinesses && initialBusinesses.length > 0) setBusinesses(initialBusinesses);
	}, [
		initialView,
		initialCategorySlug,
		businessData,
		initialReviews,
		initialBusinesses
	]);
	useEffect(() => {
		if (selectedBusinessSlug && businessData?.slug !== selectedBusinessSlug) fetchReviewsForBusiness(selectedBusinessSlug);
	}, [selectedBusinessSlug, businessData]);
	const handleSelectBusiness = (slug) => {
		const catSlug = businesses.find((b) => b.slug === slug || b.id === slug)?.category || "coaching-institutes";
		router.visit(`/business/${catSlug}/${slug}`);
	};
	const handleSelectCategory = (slug) => {
		if (slug === "all") router.visit("/business");
		else router.visit(`/business/${slug}`);
	};
	const handleOpenWriteReview = (businessId) => {
		setPreselectedBusinessId(businessId);
		setShowWriteReviewModal(true);
	};
	const handleSubmitReview = async (reviewData) => {
		const res = await fetch("/api/reviews", {
			method: "POST",
			headers: {
				"Content-Type": "application/json",
				...csrfHeaders()
			},
			body: JSON.stringify(reviewData)
		});
		if (res.status === 401) throw new Error("Please log in to publish a review.");
		const data = await res.json().catch(() => ({}));
		if (!res.ok) {
			const firstValidationError = data?.errors ? Object.values(data.errors).flat()[0] : null;
			throw new Error(typeof firstValidationError === "string" && firstValidationError || data?.error || data?.message || "Could not publish review. Please check your details and try again.");
		}
		if (data.review) {
			if (data.businessStats && viewedBusiness?.id === reviewData.businessId) setViewedBusiness((prev) => prev ? {
				...prev,
				rating: data.businessStats.rating ?? prev.rating,
				reviewCount: data.businessStats.reviewCount ?? prev.reviewCount,
				trustScore: data.businessStats.trustScore ?? prev.trustScore
			} : prev);
			await fetchBusinesses();
			if (selectedBusinessSlug) await fetchReviewsForBusiness(selectedBusinessSlug);
			else setCurrentReviews((prev) => [data.review, ...prev]);
			showFeedback("success", "Your review has been published!");
		}
	};
	const handleVoteHelpful = async (reviewId, direction) => {
		try {
			const res = await fetch(`/api/reviews/${reviewId}/vote`, {
				method: "POST",
				headers: {
					"Content-Type": "application/json",
					...csrfHeaders()
				},
				body: JSON.stringify({ direction })
			});
			if (res.status === 401) {
				showFeedback("error", "Please log in to vote on reviews.");
				return;
			}
			const updated = await res.json().catch(() => ({}));
			if (!res.ok || typeof updated?.helpfulCount !== "number") {
				showFeedback("error", updated?.error || updated?.message || "Could not record your vote.");
				return;
			}
			setCurrentReviews((prev) => prev.map((r) => r.id === reviewId ? {
				...r,
				helpfulCount: updated.helpfulCount,
				unhelpfulCount: updated.unhelpfulCount
			} : r));
		} catch (err) {
			console.error("Error voting on review:", err);
			showFeedback("error", "Network error while recording your vote.");
		}
	};
	const handleAddReply = async (reviewId, replyText) => {
		try {
			const res = await fetch(`/api/reviews/${reviewId}/reply`, {
				method: "POST",
				headers: {
					"Content-Type": "application/json",
					...csrfHeaders()
				},
				body: JSON.stringify({
					authorName: "Official Business Representative",
					authorRole: "Manager",
					content: replyText
				})
			});
			if (res.status === 401) {
				showFeedback("error", "Please log in as the listing owner to reply.");
				return false;
			}
			const updated = await res.json().catch(() => ({}));
			if (!res.ok || !updated?.businessReply) {
				showFeedback("error", updated?.error || updated?.message || "Could not post reply.");
				return false;
			}
			setCurrentReviews((prev) => prev.map((r) => r.id === reviewId ? {
				...r,
				businessReply: updated.businessReply
			} : r));
			showFeedback("success", "Official reply posted.");
			return true;
		} catch (err) {
			console.error("Error adding reply:", err);
			showFeedback("error", "Network error while posting reply.");
			return false;
		}
	};
	const directoryBusinesses = businesses.filter((b) => {
		if (selectedCategorySlug !== "all" && b.category !== selectedCategorySlug) return false;
		return true;
	});
	const selectedBusinessObject = viewedBusiness || businesses.find((b) => b.slug === selectedBusinessSlug || b.id === selectedBusinessSlug) || businesses[0];
	return /* @__PURE__ */ jsxs(Fragment, { children: [activeView === "profile" && viewedBusiness ? (() => {
		const numReviews = Number(viewedBusiness.reviewCount) || 0;
		const numRating = Number(viewedBusiness.rating) || 0;
		const hasValidRating = numReviews > 0 && numRating >= 1 && numRating <= 5;
		const businessSchema = {
			"@context": "https://schema.org",
			"@type": "LocalBusiness",
			"name": viewedBusiness.name,
			...viewedBusiness.logo ? { "image": viewedBusiness.logo } : {},
			...viewedBusiness.description ? { "description": viewedBusiness.description } : {},
			...viewedBusiness.phone ? { "telephone": viewedBusiness.phone } : {},
			...viewedBusiness.website ? { "url": viewedBusiness.website } : {}
		};
		if (viewedBusiness.address || viewedBusiness.city) businessSchema.address = {
			"@type": "PostalAddress",
			"streetAddress": viewedBusiness.address || "",
			"addressLocality": viewedBusiness.city || "Sikar",
			"addressRegion": "Rajasthan",
			"addressCountry": viewedBusiness.country || "IN"
		};
		if (hasValidRating) businessSchema.aggregateRating = {
			"@type": "AggregateRating",
			"ratingValue": Number(numRating.toFixed(1)),
			"reviewCount": numReviews,
			"bestRating": 5,
			"worstRating": 1
		};
		const seoDescription = numReviews > 0 ? `Read ${numReviews} verified reviews for ${viewedBusiness.name}. Trust score: ${viewedBusiness.trustScore}/100. ${viewedBusiness.description || ""}` : `Read verified details, student ratings, and coaching information for ${viewedBusiness.name}. Trust score: ${viewedBusiness.trustScore}/100. ${viewedBusiness.description || ""}`;
		return /* @__PURE__ */ jsx(SeoMeta, { meta: {
			title: `${viewedBusiness.name} Reviews & Trust Score | CoachingsinSikar`,
			description: seoDescription,
			og_image: viewedBusiness.logo,
			schemas: [businessSchema]
		} });
	})() : /* @__PURE__ */ jsx(SeoMeta, { meta: {
		title: "Coaching & Schools in Sikar Reviews & Ratings",
		description: "Read honest reviews from students and parents about coaching institutes and schools in Sikar. Compare experiences, ratings, and feedback before you choose.",
		keywords: "Compare coaching institutes Sikar, CoachingsinSikar reviews & ratings, Sikar school comparison Sikar, school ratings Sikar, Sikar coaching reviews, coaching results comparison, student coaching feedback Sikar",
		og_title: "Coaching & Schools in Sikar Reviews & Ratings",
		twitter_title: "Sikar Coaching Reviews & Ratings"
	} }), /* @__PURE__ */ jsx("div", {
		className: "coachingsinsikar-reviews-app min-h-screen flex flex-col font-sans transition-colors bg-white text-zinc-900 dark:bg-zinc-950 dark:text-white",
		children: /* @__PURE__ */ jsxs("div", {
			className: "flex-1",
			children: [
				/* @__PURE__ */ jsx(GlobalNavbar, {}),
				/* @__PURE__ */ jsxs("main", {
					className: "min-h-screen",
					children: [
						activeView === "home" && /* @__PURE__ */ jsxs("div", { children: [
							/* @__PURE__ */ jsx(HeroSection, {
								onSearchSubmit: (q) => {
									window.location.href = `/search?q=${encodeURIComponent(q)}&tab=businesses`;
								},
								onOpenAiAssistant: () => setShowSearchModal(true),
								categories,
								onSelectCategory: handleSelectCategory,
								trendingBusinesses: businesses,
								onSelectBusiness: handleSelectBusiness
							}),
							/* @__PURE__ */ jsx(CategoryGrid, {
								categories,
								onSelectCategory: handleSelectCategory
							}),
							/* @__PURE__ */ jsx("section", {
								className: "pt-16 pb-0 bg-slate-50 border-y border-slate-200 dark:bg-zinc-900 dark:border-zinc-800",
								children: /* @__PURE__ */ jsxs("div", {
									className: "max-w-7xl mx-auto px-4 sm:px-6 lg:px-8",
									children: [
										/* @__PURE__ */ jsxs("div", {
											className: "flex items-end justify-between gap-4 mb-10",
											children: [/* @__PURE__ */ jsxs("div", { children: [
												/* @__PURE__ */ jsx("div", {
													className: "text-amber-700 dark:text-amber-400 text-xs sm:text-sm font-extrabold uppercase tracking-wider mb-2",
													children: "Highest Trust Rating"
												}),
												/* @__PURE__ */ jsx("h2", {
													className: "text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white leading-snug mb-2",
													children: "Verified Top Rated Companies"
												}),
												/* @__PURE__ */ jsx("p", {
													className: "text-slate-600 dark:text-zinc-300 text-base md:text-lg leading-relaxed",
													children: "Discover the most trusted institutions based on verified student reviews."
												})
											] }), /* @__PURE__ */ jsxs(Link, {
												href: "/business",
												className: "inline-flex items-center gap-1 text-sm font-semibold text-slate-700 dark:text-zinc-300 hover:text-amber-700 dark:hover:text-amber-400 transition-colors",
												children: [
													"View All Directory (",
													businesses.length,
													") →"
												]
											})]
										}),
										/* @__PURE__ */ jsx("div", {
											className: "grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6",
											children: businesses.slice(0, 6).map((biz) => /* @__PURE__ */ jsx(BusinessCard, {
												business: biz,
												onSelectBusiness: handleSelectBusiness,
												onOpenWriteReview: handleOpenWriteReview
											}, biz.id))
										}),
										/* @__PURE__ */ jsx("div", {
											className: "mt-8 pb-8 text-center md:hidden",
											children: /* @__PURE__ */ jsxs(Link, {
												href: "/business",
												className: "inline-flex items-center gap-1 text-sm font-semibold text-slate-700 dark:text-zinc-300 hover:text-amber-700 dark:hover:text-amber-400 transition-colors",
												children: [
													"View All Directory (",
													businesses.length,
													") →"
												]
											})
										})
									]
								})
							})
						] }),
						activeView === "directory" && /* @__PURE__ */ jsxs("div", {
							className: "w-full flex flex-col min-h-screen",
							children: [/* @__PURE__ */ jsxs("section", {
								className: "relative w-full pt-12 pb-12 md:pt-16 md:pb-16 bg-slate-900 overflow-hidden",
								children: [
									/* @__PURE__ */ jsx("div", {
										className: "absolute inset-0 z-0 opacity-40 bg-cover bg-center",
										style: {
											backgroundImage: `url('/uploads/background.webp')`,
											filter: "blur(8px)"
										}
									}),
									/* @__PURE__ */ jsx("div", { className: "absolute inset-0 z-0 bg-gradient-to-b from-slate-900/80 via-slate-900/95 to-slate-950" }),
									/* @__PURE__ */ jsx("div", {
										className: "relative z-10 w-full mx-auto px-4 sm:px-6 lg:px-8",
										children: /* @__PURE__ */ jsxs("div", {
											className: "flex flex-col items-center text-center",
											children: [
												/* @__PURE__ */ jsxs("div", {
													className: "inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-blue-500/20 text-blue-400 text-xs font-bold tracking-widest uppercase border border-blue-500/30 mb-6 shadow-[0_0_15px_rgba(59,130,246,0.15)]",
													children: [/* @__PURE__ */ jsx(Grid3X3, { className: "w-4 h-4" }), "Verified Directory"]
												}),
												/* @__PURE__ */ jsx("h1", {
													className: "text-4xl sm:text-5xl md:text-6xl font-extrabold text-white mb-5 leading-[1.2]",
													children: selectedCategorySlug === "all" ? "Global Business Directory" : categories.find((c) => c.slug === selectedCategorySlug)?.name || selectedCategorySlug.replace(/-/g, " ").replace(/\b\w/g, (l) => l.toUpperCase()) + " Directory"
												}),
												/* @__PURE__ */ jsxs("p", {
													className: "text-base sm:text-lg text-slate-300 max-w-2xl mx-auto mb-10 leading-relaxed",
													children: [
														"Explore ",
														/* @__PURE__ */ jsx("span", {
															className: "font-bold text-white",
															children: directoryBusinesses.length
														}),
														" verified institutes and listings, evaluated by student reviews and transparent trust scores."
													]
												}),
												/* @__PURE__ */ jsxs("div", {
													className: "w-full flex flex-wrap justify-center gap-3",
													children: [/* @__PURE__ */ jsx("button", {
														onClick: () => setSelectedCategorySlug("all"),
														className: `px-5 py-2.5 rounded-full font-bold transition-all duration-300 text-sm shadow-sm ${selectedCategorySlug === "all" ? "bg-blue-600 text-white shadow-blue-600/30 scale-105 border-none outline-none focus:outline-none ring-0 focus:ring-0" : "bg-slate-800/60 text-slate-300 hover:bg-slate-700 hover:text-white border border-slate-700/50 backdrop-blur-sm"}`,
														children: "All Categories"
													}), categories.map((c) => /* @__PURE__ */ jsx("button", {
														onClick: () => setSelectedCategorySlug(c.slug),
														className: `px-5 py-2.5 rounded-full font-bold transition-all duration-300 text-sm shadow-sm ${selectedCategorySlug === c.slug ? "bg-blue-600 text-white shadow-blue-600/30 scale-105 border-none outline-none focus:outline-none ring-0 focus:ring-0" : "bg-slate-800/60 text-slate-300 hover:bg-slate-700 hover:text-white border border-slate-700/50 backdrop-blur-sm"}`,
														children: c.name
													}, c.id))]
												})
											]
										})
									})
								]
							}), /* @__PURE__ */ jsx("div", {
								className: "flex-grow py-16 bg-slate-50 dark:bg-zinc-950",
								children: /* @__PURE__ */ jsx("div", {
									className: "max-w-7xl mx-auto px-4 sm:px-6 lg:px-8",
									children: directoryBusinesses.length > 0 ? /* @__PURE__ */ jsx("div", {
										className: "grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6",
										children: directoryBusinesses.map((biz) => /* @__PURE__ */ jsx(BusinessCard, {
											business: biz,
											onSelectBusiness: handleSelectBusiness,
											onOpenWriteReview: handleOpenWriteReview
										}, biz.id))
									}) : /* @__PURE__ */ jsxs("div", {
										className: "bg-white dark:bg-zinc-900 border border-slate-200 dark:border-zinc-800 rounded-2xl p-10 sm:p-14 text-center max-w-2xl mx-auto shadow-sm",
										children: [
											/* @__PURE__ */ jsx("h2", {
												className: "text-2xl font-bold text-slate-900 dark:text-white mb-3",
												children: "No listings in this category yet"
											}),
											/* @__PURE__ */ jsx("p", {
												className: "text-base text-slate-600 dark:text-zinc-400 leading-relaxed mb-7",
												children: "We are actively adding verified institutes and organizations to this section. Browse the full directory or submit a listing to get started."
											}),
											/* @__PURE__ */ jsxs("div", {
												className: "flex flex-wrap items-center justify-center gap-3",
												children: [/* @__PURE__ */ jsx("button", {
													type: "button",
													onClick: () => handleSelectCategory("all"),
													className: "btn-amber h-11 px-6 rounded-full text-sm",
													children: "Browse All Listings"
												}), /* @__PURE__ */ jsx(Link, {
													href: "/businesses/create",
													className: "inline-flex items-center justify-center h-11 px-6 rounded-full bg-blue-600 hover:bg-blue-700 text-white font-semibold text-sm transition-colors",
													children: "Add Your Institute"
												})]
											})
										]
									})
								})
							})]
						}),
						activeView === "profile" && selectedBusinessObject && /* @__PURE__ */ jsx(Suspense, {
							fallback: /* @__PURE__ */ jsx("div", {
								className: "min-h-screen py-24 text-center text-slate-500 dark:text-zinc-400",
								children: "Loading business profile..."
							}),
							children: /* @__PURE__ */ jsx(BusinessProfileView, {
								business: selectedBusinessObject,
								reviews: currentReviews,
								allBusinesses: businesses,
								onOpenWriteReview: handleOpenWriteReview,
								onVoteHelpful: handleVoteHelpful,
								onAddReply: handleAddReply
							})
						})
					]
				}),
				actionFeedback && /* @__PURE__ */ jsxs("div", {
					role: "alert",
					className: `fixed bottom-5 right-5 z-[110] max-w-sm rounded-2xl px-4 py-3 text-sm font-semibold shadow-xl border backdrop-blur-md flex items-center gap-3 ${actionFeedback.type === "error" ? "bg-rose-50/95 dark:bg-rose-950/95 border-rose-200 dark:border-rose-800 text-rose-800 dark:text-rose-200" : "bg-emerald-50/95 dark:bg-emerald-950/95 border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200"}`,
					children: [/* @__PURE__ */ jsx("span", {
						className: "flex-1",
						children: actionFeedback.message
					}), /* @__PURE__ */ jsx("button", {
						type: "button",
						onClick: () => setActionFeedback(null),
						className: "text-xs font-bold opacity-70 hover:opacity-100",
						"aria-label": "Dismiss notification",
						children: "✕"
					})]
				}),
				/* @__PURE__ */ jsxs(Suspense, {
					fallback: null,
					children: [showSearchModal && /* @__PURE__ */ jsx(AiSearchModal, {
						onClose: () => setShowSearchModal(false),
						onSelectBusiness: handleSelectBusiness
					}), showWriteReviewModal && /* @__PURE__ */ jsx(SubmitReviewModal, {
						businesses,
						preselectedBusinessId,
						onClose: () => setShowWriteReviewModal(false),
						onSubmit: handleSubmitReview
					})]
				}),
				/* @__PURE__ */ jsx(ReviewsFAQ, { business: viewedBusiness }),
				/* @__PURE__ */ jsx(BlogFooter, {})
			]
		})
	})] });
}
//#endregion
export { App as default };
