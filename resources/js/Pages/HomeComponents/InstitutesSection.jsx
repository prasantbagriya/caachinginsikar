import React from 'react';
import { Star, ShieldCheck, MapPin } from 'lucide-react';
import { Link, Image } from './utils';

const InstitutesSection = ({ featuredBusinesses, basePath }) => {
    const businesses = featuredBusinesses || [];
    if (businesses.length === 0) return null;

    return (
        <section id="top-institutes" className="pt-10 pb-0 md:pt-14 md:pb-0 bg-white dark:bg-zinc-950 border-b border-slate-200 dark:border-zinc-800">
            <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div className="flex justify-between items-end mb-8 md:mb-10 gap-4">
                    <div>
                        <h2 className="text-2xl md:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight">Featured Institutes & Reviews</h2>
                        <p className="text-slate-500 dark:text-zinc-400 mt-2 text-base md:text-lg">Explore top listings based on courses, verified reviews, results and trust scores.</p>
                    </div>
                    <Link href={`${basePath}/business`} className="hidden md:inline-flex items-center justify-center bg-blue-600 hover:bg-blue-700 text-white font-semibold py-2 px-5 rounded-full transition-colors text-sm shrink-0 whitespace-nowrap shadow-sm">
                        View All
                    </Link>
                </div>

                <div className="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    {businesses.map((biz) => {
                        const categorySlug = biz.category || 'coaching-institutes';
                        const reviewUrl = `${basePath}/business/${categorySlug}/${biz.slug || biz.id}`;
                        const coverSrc = biz.cover_image || biz.coverImage || biz.logo;
                        const trust = biz.trust_score || biz.trustScore || 85;

                        return (
                            <article key={biz.id} className="bg-white dark:bg-zinc-900 rounded-2xl overflow-hidden border border-slate-200 dark:border-zinc-800 hover:-translate-y-1 transition-all duration-300 flex flex-col group shadow-sm hover:shadow-md">
                                <Link href={reviewUrl} className="relative aspect-[21/9] w-full flex items-center justify-center overflow-hidden bg-slate-900">
                                    {coverSrc && (
                                        <Image src={coverSrc} alt="" aria-hidden="true" fill width="672" height="288" style={{ objectFit: 'cover' }} className="opacity-70 group-hover:scale-105 transition-transform duration-500" />
                                    )}
                                    <div className="absolute inset-0 bg-gradient-to-t from-slate-950/80 via-slate-900/40 to-slate-900/30"></div>
                                    {biz.logo ? (
                                        <img src={biz.logo} alt={biz.name} width="64" height="64" loading="lazy" decoding="async" className="relative z-10 w-16 h-16 rounded-full object-cover border-2 border-white dark:border-zinc-800 shadow-lg bg-white" />
                                    ) : (
                                        <div className="relative z-10 w-16 h-16 rounded-full border-2 border-white/80 bg-blue-600 text-white font-extrabold text-xl flex items-center justify-center shadow-lg">
                                            {(biz.name || 'C').charAt(0).toUpperCase()}
                                        </div>
                                    )}
                                    <div className="absolute top-2.5 right-2.5 z-10 bg-white/95 dark:bg-zinc-900/95 backdrop-blur-sm px-2.5 py-0.5 rounded-full shadow-sm border border-slate-200/70 dark:border-zinc-700 text-[11px] font-bold text-slate-900 dark:text-white flex items-center gap-1">
                                        <span className="text-blue-600 dark:text-blue-400">{trust}</span><span className="text-slate-400">/100</span>
                                    </div>
                                </Link>

                                <div className="p-5 flex-grow flex flex-col">
                                    <h3 className="text-lg font-bold text-slate-900 dark:text-white leading-snug mb-3 group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors">
                                        <Link href={reviewUrl} className="focus:outline-none">{biz.name}</Link>
                                    </h3>

                                    <div className="flex flex-wrap items-center gap-3 text-sm text-slate-500 dark:text-zinc-400 mb-3.5">
                                        <span className="inline-flex items-center gap-1 text-amber-700 dark:text-amber-400 font-semibold">
                                            <svg className="w-3.5 h-3.5 fill-amber-500 text-amber-500" viewBox="0 0 24 24" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" /></svg> {biz.rating || 4.5}
                                        </span>
                                        <span className="text-sm text-slate-500 dark:text-zinc-400">
                                            {(biz.review_count || biz.reviewCount || 0).toLocaleString()} reviews
                                        </span>
                                    </div>

                                    <div className="flex flex-wrap gap-2 mb-5">
                                        <span className="bg-blue-50 dark:bg-blue-900/30 text-blue-700 dark:text-blue-400 text-xs font-semibold px-2 py-0.5 rounded-md border border-blue-100 dark:border-blue-800/30">{biz.category_name || biz.categoryName || biz.category}</span>
                                        {biz.isVerified && <span className="bg-emerald-50 dark:bg-emerald-900/30 text-emerald-700 dark:text-emerald-400 text-xs font-semibold px-2 py-0.5 rounded-md border border-emerald-200 dark:border-emerald-800/30 flex items-center gap-1"><svg className="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.5" strokeLinecap="round" strokeLinejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" /><path d="m9 12 2 2 4-4" /></svg> Verified</span>}
                                        {biz.location && <span className="bg-slate-50 dark:bg-zinc-800 text-slate-700 dark:text-zinc-300 text-xs font-semibold px-2 py-0.5 rounded-md border border-slate-200 dark:border-zinc-700 flex items-center gap-1"><svg className="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z" /><circle cx="12" cy="10" r="3" /></svg>{biz.location}</span>}
                                    </div>

                                    <div className="mt-auto pt-3 flex gap-2.5 border-t border-slate-100 dark:border-zinc-800">
                                        <Link
                                            href={reviewUrl}
                                            aria-label={`View Profile of ${biz.name}`}
                                            className="flex-1 h-10 flex items-center justify-center gap-1.5 bg-slate-50 dark:bg-zinc-800/60 hover:bg-blue-50 dark:hover:bg-blue-900/20 border border-slate-200 dark:border-zinc-700 hover:border-blue-300 dark:hover:border-blue-700/50 text-slate-700 dark:text-zinc-200 hover:text-blue-600 dark:hover:text-blue-400 font-semibold rounded-xl transition-colors text-[13px]"
                                        >
                                            <svg className="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round">
                                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2" /><circle cx="12" cy="7" r="4" />
                                            </svg>
                                            <span>Profile</span>
                                        </Link>
                                        <Link
                                            href={reviewUrl + "#reviews"}
                                            aria-label={`Read Reviews for ${biz.name} (${biz.review_count || biz.reviewCount || 0})`}
                                            className="flex-1 h-10 flex items-center justify-center gap-1.5 bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-xl transition-colors text-[13px] shadow-sm"
                                        >
                                            <svg className="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round">
                                                <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" />
                                            </svg>
                                            <span>Reviews</span>
                                            {(biz.review_count > 0 || biz.reviewCount > 0) && (
                                                <span className="bg-white/20 text-white text-[10px] font-bold px-1.5 py-0.5 rounded-full leading-none ml-0.5">
                                                    {biz.review_count || biz.reviewCount}
                                                </span>
                                            )}
                                        </Link>
                                    </div>
                                </div>
                            </article>
                        )
                    })}
                </div>

                <div className="mt-8 pb-6 text-center md:hidden">
                    <Link href={`${basePath}/business`} className="inline-flex items-center justify-center w-full px-6 py-3 rounded-full bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm shadow-md transition-colors">
                        View All Institutes ➔
                    </Link>
                </div>
            </div>
        </section>
    );
};

export default InstitutesSection;

