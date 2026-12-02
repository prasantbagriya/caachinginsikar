import React, { useState } from 'react';
import { Link } from '@inertiajs/react';
import { Search, Sparkles, ShieldCheck, TrendingUp } from 'lucide-react';
import { Category, Business } from '../types';

interface HeroSectionProps {
  onSearchSubmit: (query: string) => void;
  onOpenAiAssistant: () => void;
  categories: Category[];
  onSelectCategory: (slug: string) => void;
  trendingBusinesses: Business[];
  onSelectBusiness: (slug: string) => void;
}

export const HeroSection: React.FC<HeroSectionProps> = ({
  onSearchSubmit,
  onOpenAiAssistant,
  categories,
  onSelectCategory,
  trendingBusinesses,
  onSelectBusiness,
}) => {
  const [query, setQuery] = useState('');
  const [showSuggestions, setShowSuggestions] = useState(false);

  const handleSearch = (e: React.FormEvent) => {
    e.preventDefault();
    if (query.trim()) {
      onSearchSubmit(query.trim());
    }
  };

  return (
    <section className="relative w-full min-h-[500px] md:min-h-[600px] flex items-center overflow-hidden bg-slate-900">
      {/* Background Image & Tint */}
      <img
          src="/uploads/background.webp"
          alt=""
          aria-hidden="true"
          fetchPriority="high"
          loading="eager"
          decoding="async"
          className="absolute inset-0 z-0 w-full h-full object-cover"
      />
      <div className="absolute inset-0 z-0 bg-slate-900/85 pointer-events-none"></div>
      
      <div className="relative z-10 w-full mx-auto px-4 sm:px-6 lg:px-8 pt-4 pb-10 md:pt-6 md:pb-14">
        <div className="text-center w-full">
          
          <div className="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-blue-500/20 text-blue-400 text-xs font-bold tracking-wide border border-blue-500/30">
            <ShieldCheck className="w-4 h-4 text-blue-400" />
            <span className="uppercase tracking-widest">Editorial Reputation Intelligence Platform</span>
          </div>

          <h1 className="text-4xl sm:text-5xl md:text-6xl lg:text-6xl xl:text-7xl font-extrabold leading-[1.22] text-white mt-5 mb-5">
            Read Reviews. <br className="hidden sm:block" />
            <span className="text-blue-400">Trust What You Buy.</span>
          </h1>

          <p className="text-base sm:text-lg text-white/85 leading-relaxed max-w-2xl mx-auto mb-4">
            Discover verified coaching institutes, schools, and colleges in Sikar evaluated by authentic student reviews and transparent trust scores.
          </p>

          <form onSubmit={handleSearch} className="pt-6 pb-2 max-w-3xl mx-auto relative">
             <div className="relative flex items-center gap-2 rounded-full bg-white p-2 w-full z-20 border-2 border-transparent transition-all duration-200 hover:border-blue-400 focus-within:border-blue-500 focus-within:shadow-[0_0_0_4px_rgba(59,130,246,0.15)] group">
               <Search className="w-5 h-5 text-slate-400 ml-4 shrink-0" />
               <input
                 type="text"
                 value={query}
                 onChange={(e) => {
                   setQuery(e.target.value);
                   setShowSuggestions(true);
                 }}
                 onFocus={() => setShowSuggestions(true)}
                 onBlur={() => setTimeout(() => setShowSuggestions(false), 200)}
                 placeholder="Search coaching, category, or ask AI... e.g. 'Matrix JEE Academy'"
                 className="flex-1 border-0 outline-none focus:ring-0 text-slate-900 text-sm md:text-base py-2.5 bg-transparent placeholder-slate-400 px-2"
               />
               
               <button
                  type="button"
                  onClick={onOpenAiAssistant}
                  className="hidden sm:flex items-center gap-1.5 px-4 py-2.5 text-sm font-semibold rounded-full bg-blue-50 text-blue-700 hover:bg-blue-100 transition shrink-0 border border-blue-200 outline-none ring-0 shadow-sm"
                >
                  <Sparkles className="w-4 h-4 text-blue-600" />
                  <span>Ask AI</span>
                </button>

               <button
                 type="submit"
                 className="bg-blue-600 hover:bg-blue-700 text-white font-semibold rounded-full px-8 py-2.5 transition-colors shrink-0 border-none outline-none focus:outline-none ring-0 focus:ring-0"
               >
                 Search
               </button>
             </div>

             {/* Search Suggestions Dropdown */}
             {showSuggestions && query.trim().length > 0 && (
                <div className="absolute top-[calc(100%-0.5rem)] left-0 right-0 mt-3 bg-white rounded-2xl shadow-2xl overflow-hidden z-50 border border-slate-100 max-h-[300px] overflow-y-auto text-left">
                    {(() => {
                        const filteredBiz = (trendingBusinesses || []).filter(b => b.name.toLowerCase().includes(query.toLowerCase())).slice(0, 4);
                        const filteredCat = (categories || []).filter(c => c.name.toLowerCase().includes(query.toLowerCase())).slice(0, 2);
                        
                        if (filteredBiz.length === 0 && filteredCat.length === 0) {
                            return <div className="p-4 text-center text-slate-500 text-sm">No results found for "{query}"</div>;
                        }
                        
                        const basePath = typeof window !== 'undefined' && (window as any).BASE_PATH ? (window as any).BASE_PATH : '';
                        
                        return (
                            <div className="py-2">
                                {filteredCat.length > 0 && (
                                    <div className="mb-2">
                                        <div className="px-4 py-1.5 text-xs font-bold text-slate-400 uppercase tracking-wider">Categories</div>
                                        {filteredCat.map(cat => (
                                            <Link 
                                                key={`cat-${cat.id}`} 
                                                href={`${basePath}/business/${cat.slug || cat.name.toLowerCase().replace(/\s+/g, '-')}`}
                                                className="flex items-center gap-3 px-4 py-2.5 hover:bg-slate-50 transition-colors"
                                            >
                                                <div className="bg-blue-50 p-2 rounded-lg text-blue-600"><TrendingUp size={16} /></div>
                                                <span className="font-medium text-slate-800">{cat.name}</span>
                                            </Link>
                                        ))}
                                    </div>
                                )}
                                
                                {filteredBiz.length > 0 && (
                                    <div>
                                        <div className="px-4 py-1.5 text-xs font-bold text-slate-400 uppercase tracking-wider">Institutes</div>
                                        {filteredBiz.map(biz => (
                                            <Link 
                                                key={`biz-${biz.id}`} 
                                                href={`${basePath}/business/${biz.category || 'coaching-institutes'}/${biz.slug}`}
                                                className="flex items-center gap-3 px-4 py-2.5 hover:bg-slate-50 transition-colors"
                                            >
                                                <div className="w-10 h-10 bg-slate-100 rounded-lg overflow-hidden flex-shrink-0 relative border border-slate-200 flex items-center justify-center">
                                                    {biz.logo ? (
                                                      <img src={biz.logo} alt={biz.name} width="44" height="44" className="w-full h-full object-contain" />
                                                    ) : (
                                                      <span className="text-sm font-bold text-blue-600">{(biz.name || 'C').charAt(0).toUpperCase()}</span>
                                                    )}
                                                </div>
                                                <div className="flex flex-col">
                                                    <span className="font-medium text-slate-800">{biz.name}</span>
                                                    <span className="text-xs text-slate-500">{biz.categoryName || biz.category}</span>
                                                </div>
                                            </Link>
                                        ))}
                                    </div>
                                )}
                            </div>
                        );
                    })()}
                </div>
             )}
          </form>

          {/* Quick Categories */}
          <div className="pt-2 flex flex-wrap items-center justify-center gap-2">
            <span className="text-xs font-bold uppercase text-white/50 mr-1 tracking-wider">Trending:</span>
            {categories.slice(0, 5).map((cat) => (
              <button
                key={cat.id}
                onClick={() => onSelectCategory(cat.slug)}
                className="px-4 py-1.5 rounded-full bg-white/10 text-white hover:bg-white/20 transition-colors text-xs font-semibold border-none outline-none focus:outline-none ring-0"
              >
                {cat.name}
              </button>
            ))}
          </div>

          {/* Main Action Buttons */}
          <div className="pt-8 flex flex-wrap justify-center gap-3">
              <Link href={`${typeof window !== 'undefined' && (window as any).BASE_PATH ? (window as any).BASE_PATH : ''}/business`} className="btn-amber h-11 px-6 rounded-full transition-colors text-center inline-flex items-center justify-center">
                  Explore Institutes
              </Link>
              <Link href={`${typeof window !== 'undefined' && (window as any).BASE_PATH ? (window as any).BASE_PATH : ''}/blog`} className="h-11 px-6 rounded-full bg-white/10 hover:bg-white/20 border border-white/25 text-white font-semibold transition-colors text-center inline-flex items-center justify-center">
                  Browse Articles
              </Link>
          </div>
        </div>

      </div>
    </section>
  );
};

