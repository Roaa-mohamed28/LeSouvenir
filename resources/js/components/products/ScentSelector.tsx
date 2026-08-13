import type { ScentVariant } from "../../types";
import { ExpandableScentList } from "./ExpandableScentList";

interface ScentSelectorProps {
  scents?: ScentVariant[];
  selectedScent: string | null;
  onSelectScent: (scent: string) => void;
  hasError?: boolean;
}

export function ScentSelector({ scents, selectedScent, onSelectScent, hasError }: ScentSelectorProps) {
  if (!scents || scents.length === 0) return null;
  return (
    <ExpandableScentList
      scents={scents}
      selectedScent={selectedScent}
      onSelectScent={onSelectScent}
      hasError={hasError}
    />
  );
}
