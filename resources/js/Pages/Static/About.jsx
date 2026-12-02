import React from 'react';
import { Head, Link } from '@inertiajs/react';
import GlobalNavbar from '../../NextComponents/GlobalNavbar';
import BlogFooter from '../../NextComponents/BlogFooter';
import { Target, BookOpen, ShieldCheck, Users, ChevronRight, Sparkles, Building, IndianRupee, Newspaper, Star } from 'lucide-react';
import AnimatedBorderCard from '../../Components/AnimatedBorderCard';

export default function About() {
    return (
        <div className="bg-slate-50 dark:bg-zinc-950 min-h-screen text-slate-900 dark:text-white font-sans selection:bg-blue-500/30 flex flex-col transition-colors duration-300">
            <Head>
                <title>About Us | CoachingsinSikar</title>
                <meta name="description" content="CoachingsinSikar helps you explore the best coaching institutes and schools in Sikar with useful guides, comparisons, fees and results." />
                <meta name="keywords" content="best CoachingsinSikar, top coaching institutes Sikar, coaching fees in Sikar, coaching results Sikar, coaching reviews Sikar, Best JEE coaching Sikar, Top NEET coaching Sikar, Best schools in Sikar" />
                
                {/* Open Graph / Facebook */}
                <meta property="og:type" content="website" />
                <meta property="og:title" content="About Us – CoachingsinSikar | Find the Best Coaching" />
                <meta property="og:description" content="Get to know all about our educational guide and our goal of helping students and parents research coaching institutes, schools, and educational options in Sikar." />
                
                {/* Twitter */}
                <meta name="twitter:card" content="summary_large_image" />
                <meta name="twitter:title" content="About CoachingsinSikar – Find the Best Coaching" />
                <meta name="twitter:description" content="Learn how CoachingsinSikar helps students and parents research and compare coaching and school options." />
            </Head>
            
            <GlobalNavbar />
            
            <main className="flex-grow">
                {/* Hero Section */}
                <section className="relative w-full py-24 md:py-32 flex items-center justify-center overflow-hidden bg-slate-900">
                    <div className="absolute inset-0 z-0 opacity-40 bg-[url('/uploads/aboutus.webp')] bg-cover bg-center" role="img" aria-label="About Us Background"></div>
                    <div className="absolute inset-0 z-0 bg-gradient-to-t from-slate-900 via-slate-900/90 to-slate-900/60"></div>
                    
                    <div className="relative z-10 w-full max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center pt-4 md:pt-6">
                        <div className="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-blue-500/10 text-blue-400 text-xs font-bold tracking-widest uppercase mb-6 border border-blue-500/20 backdrop-blur-md">
                            <Sparkles className="w-4 h-4" /> About Us
                        </div>
                        <h1 className="text-4xl sm:text-5xl lg:text-6xl font-extrabold tracking-tight mb-8 leading-tight text-white">
                            Discover the Best <span className="text-amber-400">Education</span> in Sikar
                        </h1>
                        <p className="text-lg sm:text-xl text-white/80 leading-relaxed max-w-2xl mx-auto">
                            Your most trusted companion for navigating the educational landscape of Sikar. From top coaching institutes to verified reviews and admissions.
                        </p>
                    </div>
                </section>

                {/* Introduction Content */}
                <section className="px-4 sm:px-6 lg:px-8 py-16 lg:py-24 max-w-7xl mx-auto">
                    <div className="space-y-6 text-slate-700 dark:text-zinc-300 text-lg leading-relaxed font-medium">
                        <p>Sikar becomes a familiar name for students preparing for competitive exams. More than 50 coaching institutes and coaching centres are currently serving students across the city, and around 80,000 students prepare for NEET and JEE in Sikar every year. Along with coaching, the district has 3,000+ schools, colleges, and other educational institutions serving students from Sikar and nearby areas.</p>
                        
                        <p>With so many options available, students and parents often have very specific questions. Which coaching is right for JEE or NEET? What are the fees? Which schools are worth considering? Where can students find information about admissions, results, courses, or facilities? CoachingsinSikar was created around these everyday questions.</p>
                        
                        <p>We bring information about top CoachingsinSikar, schools, colleges, courses, fees, admissions, results, Olympiads, and education news together in one place. Instead of limiting the website to a list of institutes, we also publish detailed blogs on topics people search for before making an education-related decision.</p>
                        
                        <p>Our Coaching section covers different preparation options, including top JEE CoachingsinSikar, best CoachingsinSikar for NEET, best IAS coachings, top CA coaching, best CLAT coaching, best academy for NDA, defence, and other competitive examinations. The Schools section covers Best CBSE schools, Top RBSE schools, boarding residential schools in Sikar, school admissions, and other school-related information, while our college and education content helps readers explore higher-education options in Sikar.</p>
                        
                        <p>Another important part of the website is Reviews and Community feedback. A coaching institute or school can look very different on paper from the experience of an actual student or parent. Reviews give readers another perspective and help them understand what others have experienced. We aim to make this information useful while keeping the reader free to form their own opinion.</p>
                        
                        <p>We also keep an eye on what is happening in Sikar's education community. Exam results, student achievements, Olympiads, scholarships, important announcements, and education updates are covered through our News, Results and Olympiad sections. Our blogs go a step further by answering specific questions about coaching, schools, colleges and competitive-exam preparation.</p>
                    </div>
                </section>

                {/* Features Grid */}
                <section className="bg-white dark:bg-zinc-900 py-20 border-y border-slate-200 dark:border-zinc-800">
                    <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                        <div className="text-center max-w-3xl mx-auto mb-16">
                            <h2 className="text-3xl md:text-4xl font-extrabold text-slate-900 dark:text-white mb-6">What You Can Find on CoachingsinSikar</h2>
                            <p className="text-lg text-slate-600 dark:text-zinc-400">
                                There is a lot more to finding the right education option than simply knowing the name of an institute or school. That is why we cover different parts of Sikar's education scene, from coaching and schools to fees, reviews, results , and local updates. Here are some of the main information we avail through this <a href="https://coachingsinsikar.com/" className="text-blue-600 dark:text-blue-400 font-semibold hover:underline">https://coachingsinsikar.com/</a> website.
                            </p>
                        </div>

                        <div className="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
                            {/* Feature 1 */}
                            <AnimatedBorderCard containerClassName="h-full" className="h-full p-8 bg-slate-50 dark:bg-zinc-950 flex flex-col justify-start">
                                <div className="w-14 h-14 rounded-2xl bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center mb-6">
                                    <Target className="w-7 h-7 text-blue-600 dark:text-blue-400" />
                                </div>
                                <h3 className="text-xl font-bold text-slate-900 dark:text-white mb-3">Coaching Institutes & JEE / NEET</h3>
                                <p className="text-slate-600 dark:text-zinc-400 leading-relaxed font-medium">
                                    Explore verified profiles and comparisons for JEE, NEET, UPSC, CA, CLAT, NDA, and Olympiad coaching institutes in Sikar, covering courses, faculty, and batch details.
                                </p>
                            </AnimatedBorderCard>

                            {/* Feature 2 */}
                            <AnimatedBorderCard containerClassName="h-full" className="h-full p-8 bg-slate-50 dark:bg-zinc-950 flex flex-col justify-start">
                                <div className="w-14 h-14 rounded-2xl bg-emerald-100 dark:bg-emerald-900/30 flex items-center justify-center mb-6">
                                    <Building className="w-7 h-7 text-emerald-600 dark:text-emerald-400" />
                                </div>
                                <h3 className="text-xl font-bold text-slate-900 dark:text-white mb-3">Schools, Colleges & Healthcare</h3>
                                <p className="text-slate-600 dark:text-zinc-400 leading-relaxed font-medium">
                                    Browse CBSE, RBSE, and residential schools alongside degree and medical colleges, higher-education courses, and institutional facilities across Sikar.
                                </p>
                            </AnimatedBorderCard>

                            {/* Feature 3 */}
                            <AnimatedBorderCard containerClassName="h-full" className="h-full p-8 bg-slate-50 dark:bg-zinc-950 flex flex-col justify-start">
                                <div className="w-14 h-14 rounded-2xl bg-amber-100 dark:bg-amber-900/30 flex items-center justify-center mb-6">
                                    <BookOpen className="w-7 h-7 text-amber-600 dark:text-amber-400" />
                                </div>
                                <h3 className="text-xl font-bold text-slate-900 dark:text-white mb-3">In-Depth Education Guides</h3>
                                <p className="text-slate-600 dark:text-zinc-400 leading-relaxed font-medium">
                                    Read practical articles answering real student and parent questions around choosing an institute, Olympiad and foundation prep, hostels, and study strategies.
                                </p>
                            </AnimatedBorderCard>

                            {/* Feature 4 */}
                            <AnimatedBorderCard containerClassName="h-full" className="h-full p-8 bg-slate-50 dark:bg-zinc-950 flex flex-col justify-start">
                                <div className="w-14 h-14 rounded-2xl bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center mb-6">
                                    <Users className="w-7 h-7 text-blue-600 dark:text-blue-400" />
                                </div>
                                <h3 className="text-xl font-bold text-slate-900 dark:text-white mb-3">Reviews & Student Community</h3>
                                <p className="text-slate-600 dark:text-zinc-400 leading-relaxed font-medium">
                                    Compare honest reviews, ratings, and peer discussions from students and parents who have experienced Sikar's coaching institutes and schools firsthand.
                                </p>
                            </AnimatedBorderCard>

                            {/* Feature 5 */}
                            <AnimatedBorderCard containerClassName="h-full" className="h-full p-8 bg-slate-50 dark:bg-zinc-950 flex flex-col justify-start">
                                <div className="w-14 h-14 rounded-2xl bg-amber-100 dark:bg-amber-900/30 flex items-center justify-center mb-6">
                                    <IndianRupee className="w-7 h-7 text-amber-600 dark:text-amber-400" />
                                </div>
                                <h3 className="text-xl font-bold text-slate-900 dark:text-white mb-3">Fees, Scholarships & Admissions</h3>
                                <p className="text-slate-600 dark:text-zinc-400 leading-relaxed font-medium">
                                    Review transparent coaching, school, and college fee structures, admission timelines, eligibility rules, and scholarship test opportunities before applying.
                                </p>
                            </AnimatedBorderCard>

                            {/* Feature 6 */}
                            <AnimatedBorderCard containerClassName="h-full" className="h-full p-8 bg-slate-50 dark:bg-zinc-950 flex flex-col justify-start">
                                <div className="w-14 h-14 rounded-2xl bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center mb-6">
                                    <Newspaper className="w-7 h-7 text-blue-600 dark:text-blue-400" />
                                </div>
                                <h3 className="text-xl font-bold text-slate-900 dark:text-white mb-3">Results & Sikar Education News</h3>
                                <p className="text-slate-600 dark:text-zinc-400 leading-relaxed font-medium">
                                    Stay updated on JEE and NEET selections, topper achievements, exam date announcements, admission notices, and local Sikar education updates.
                                </p>
                            </AnimatedBorderCard>
                        </div>
                    </div>
                </section>

                {/* Footer Section */}
                <section className="px-4 sm:px-6 lg:px-8 py-20 max-w-7xl mx-auto">
                    <div className="bg-slate-900 rounded-3xl p-10 sm:p-14 relative overflow-hidden shadow-2xl">
                        <div className="absolute top-0 right-0 -mt-10 -mr-10 w-40 h-40 bg-blue-500 opacity-20 rounded-full blur-3xl pointer-events-none"></div>
                        <div className="absolute bottom-0 left-0 -mb-10 -ml-10 w-40 h-40 bg-amber-500 opacity-20 rounded-full blur-3xl pointer-events-none"></div>
                        
                        <div className="relative z-10">
                            <h2 className="text-3xl font-extrabold text-white mb-6">Motive of CoachingsinSikar</h2>
                            <div className="space-y-6 text-white/80 text-lg leading-relaxed font-medium">
                                <p>A student searching for the best CoachingsinSikar may also want to know its fees, courses, results or what other students say. Someone looking for schools in Sikar may have completely different questions. Our aim is to bring these everyday searches, along with college admissions, reviews and education updates, into one useful place.</p>
                                <p>Sikar's education space keeps changing, and so should the information around it. We will keep adding JEE and NEET coaching, schools, colleges, medical colleges, Olympiads, results, admissions and Sikar education news, while updating older content when things change. In simple words, we try to keep CoachingsinSikar useful as new choices and opportunities emerge.</p>
                            </div>
                        </div>
                    </div>
                </section>
            </main>
            
            <BlogFooter />
        </div>
    );
}
