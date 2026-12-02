import React from 'react';
import { 
  Cloud, 
  Sparkles, 
  ShoppingBag, 
  Hospital, 
  Server, 
  GraduationCap, 
  Building, 
  CreditCard,
  ShieldCheck,
  ArrowRight
} from 'lucide-react';
import { Category } from '../types';
import { SectionHeader } from '../../../NextComponents/UI';
import AnimatedBorderCard from '@/Components/AnimatedBorderCard';

interface CategoryGridProps {
  categories: Category[];
  onSelectCategory: (slug: string) => void;
}

const getCategoryIcon = (iconName: string) => {
  switch (iconName) {
    case 'Cloud': return Cloud;
    case 'Sparkles': return Sparkles;
    case 'ShoppingBag': return ShoppingBag;
    case 'Hospital': return Hospital;
    case 'Server': return Server;
    case 'GraduationCap': return GraduationCap;
    case 'Building': return Building;
    case 'CreditCard': return CreditCard;
    default: return ShieldCheck;
  }
};

const categoryColors: Record<string, { bg: string; icon: string; border: string; badge: string }> = {
  Cloud:        { bg: 'bg-blue-500/10',    icon: 'text-blue-600 dark:text-blue-400',       border: 'group-hover:border-blue-500/60',    badge: 'group-hover:bg-blue-600/10 group-hover:text-blue-700 dark:group-hover:text-blue-300' },
  Sparkles:     { bg: 'bg-amber-500/10',   icon: 'text-amber-600 dark:text-amber-400',     border: 'group-hover:border-amber-500/60',   badge: 'group-hover:bg-amber-600/10 group-hover:text-amber-700 dark:group-hover:text-amber-300' },
  ShoppingBag:  { bg: 'bg-amber-500/10',   icon: 'text-amber-600 dark:text-amber-400',     border: 'group-hover:border-amber-500/60',   badge: 'group-hover:bg-amber-600/10 group-hover:text-amber-700 dark:group-hover:text-amber-300' },
  Hospital:     { bg: 'bg-emerald-500/10', icon: 'text-emerald-600 dark:text-emerald-400', border: 'group-hover:border-emerald-500/60', badge: 'group-hover:bg-emerald-600/10 group-hover:text-emerald-700 dark:group-hover:text-emerald-300' },
  Server:       { bg: 'bg-blue-500/10',    icon: 'text-blue-600 dark:text-blue-400',       border: 'group-hover:border-blue-500/60',    badge: 'group-hover:bg-blue-600/10 group-hover:text-blue-700 dark:group-hover:text-blue-300' },
  GraduationCap:{ bg: 'bg-blue-500/10',    icon: 'text-blue-600 dark:text-blue-400',       border: 'group-hover:border-blue-500/60',    badge: 'group-hover:bg-blue-600/10 group-hover:text-blue-700 dark:group-hover:text-blue-300' },
  Building:     { bg: 'bg-amber-500/10',   icon: 'text-amber-600 dark:text-amber-400',     border: 'group-hover:border-amber-500/60',   badge: 'group-hover:bg-amber-600/10 group-hover:text-amber-700 dark:group-hover:text-amber-300' },
  CreditCard:   { bg: 'bg-emerald-500/10', icon: 'text-emerald-600 dark:text-emerald-400', border: 'group-hover:border-emerald-500/60', badge: 'group-hover:bg-emerald-600/10 group-hover:text-emerald-700 dark:group-hover:text-emerald-300' },
};

const defaultColor = { bg: 'bg-blue-500/10', icon: 'text-blue-600 dark:text-blue-400', border: 'group-hover:border-blue-500/60', badge: 'group-hover:bg-blue-600/10 group-hover:text-blue-700 dark:group-hover:text-blue-300' };

export const CategoryGrid: React.FC<CategoryGridProps> = ({ categories, onSelectCategory }) => {
  return (
    <section className="py-16 bg-slate-50 dark:bg-zinc-950 border-b border-slate-200 dark:border-zinc-800/60">
      <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        
        {/* Section Header */}
        <SectionHeader
          badge="Verified Business Catalog"
          badgeIcon={ShieldCheck}
          title={<>Explore Coaching & Institute Categories</>}
          description="Browse verified coaching institutes, schools, hostels, and colleges in Sikar backed by authentic student reviews."
        />

        {/* Categories Grid */}
        <div className={`grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 ${categories.length === 5 ? 'xl:grid-cols-5' : 'xl:grid-cols-4'} gap-4`}>
          {categories.map((cat) => {
            const IconComponent = getCategoryIcon(cat.iconName);
            const colors = categoryColors[cat.iconName] || defaultColor;

            return (
              <AnimatedBorderCard
                key={cat.id}
                onClick={() => onSelectCategory(cat.slug)}
                containerClassName="hover:-translate-y-0.5 cursor-pointer"
                className={`p-5 flex flex-col justify-between h-full ${colors.border}`}
              >
                {/* Subtle bg glow on hover */}
                <div className={`absolute inset-0 ${colors.bg} opacity-0 group-hover:opacity-100 transition-opacity duration-200 rounded-2xl`} />
                
                <div className="relative z-10">
                  <div className="flex items-start justify-between gap-3 mb-4">
                    <div className={`w-10 h-10 rounded-xl ${colors.bg} ${colors.icon} flex items-center justify-center group-hover:scale-110 transition-transform duration-200 shrink-0`}>
                      <IconComponent className="w-5 h-5" />
                    </div>
                    <span className={`text-[10px] font-bold px-2.5 py-1 rounded-full bg-slate-200/80 dark:bg-zinc-800 text-slate-700 dark:text-zinc-200 ${colors.badge} transition-colors duration-200 shrink-0`}>
                      {cat.businessCount > 0 ? `${cat.businessCount.toLocaleString()} Listed` : 'Explore'}
                    </span>
                  </div>

                  <h3 className="text-sm font-extrabold text-slate-900 dark:text-white mb-1.5">
                    {cat.name}
                  </h3>

                  <p className="text-xs text-slate-600 dark:text-zinc-300 line-clamp-2 leading-relaxed">
                    {cat.description}
                  </p>
                </div>

                <div className="relative z-10 mt-5 pt-3 border-t border-slate-200 dark:border-zinc-800 flex items-center justify-between text-xs font-semibold text-slate-700 dark:text-zinc-300 transition-colors duration-200">
                  <span>Browse Index</span>
                  <ArrowRight className="w-3.5 h-3.5 group-hover:translate-x-1 transition-transform duration-200 text-slate-700 dark:text-zinc-300" />
                </div>
              </AnimatedBorderCard>
            );
          })}
        </div>

      </div>
    </section>
  );
};
