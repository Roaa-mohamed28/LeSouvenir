import { motion } from "motion/react";

export function ProductGridSkeleton({ count = 6 }: { count?: number }) {
  return (
    <div className="grid gap-5 sm:grid-cols-2 xl:grid-cols-3" aria-hidden="true">
      {Array.from({ length: count }).map((_, index) => (
        <motion.div
          key={index}
          initial={{ opacity: 0 }}
          animate={{ opacity: 1 }}
          transition={{ delay: index * 0.05 }}
          className="overflow-hidden rounded-2xl border border-border bg-card shadow-sm"
        >
          <div className="aspect-[4/5] animate-pulse bg-[#F5EDE8]" />
          <div className="grid gap-3 p-4">
            <div className="h-3 w-20 animate-pulse rounded-full bg-[#F5EDE8]" />
            <div className="h-5 w-3/4 animate-pulse rounded-full bg-[#F5EDE8]" />
            <div className="h-3 w-1/2 animate-pulse rounded-full bg-[#F5EDE8]" />
            <div className="mt-2 flex items-center justify-between">
              <div className="h-5 w-16 animate-pulse rounded-full bg-[#F5EDE8]" />
              <div className="h-10 w-24 animate-pulse rounded-md bg-[#F5EDE8]" />
            </div>
          </div>
        </motion.div>
      ))}
    </div>
  );
}
