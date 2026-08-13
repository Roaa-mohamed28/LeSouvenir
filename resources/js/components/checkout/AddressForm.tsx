import type { CustomerAddress } from "../../types";
import { useStore } from "../../context/StoreContext";
import { formatCurrency } from "../../utils/format";
import { Field } from "../ui/Field";

export const FALLBACK_GOVERNORATES = [
  "Cairo / القاهرة",
  "Giza / الجيزة",
  "Alexandria / الإسكندرية",
  "Qalyubia / القليوبية",
  "Sharqia / الشرقية",
  "Dakahlia / الدقهلية",
  "Gharbia / الغربية",
  "Monufia / المنوفية",
  "Beheira / البحيرة",
  "Damietta / دمياط",
  "Port Said / بورسعيد",
  "Ismailia / الإسماعيلية",
  "Suez / السويس",
  "Red Sea / البحر الأحمر",
  "Faiyum / الفيوم",
  "Beni Suef / بني سويف",
  "Minya / المنيا",
  "Asyut / أسيوط",
  "Sohag / سوهاج",
  "Qena / قنا",
  "Luxor / الأقصر",
  "Aswan / أسوان",
  "Matrouh / مطروح",
];

interface AddressFormProps {
  address: CustomerAddress;
  onChange: (address: CustomerAddress) => void;
  errors?: Partial<Record<keyof CustomerAddress, string>>;
}

export function AddressForm({ address, onChange, errors }: AddressFormProps) {
  const { settings } = useStore();
  const governorates = settings.delivery.governorates;

  const updateField = (field: keyof CustomerAddress, value: string) => {
    onChange({ ...address, [field]: value });
  };

  return (
    <div className="grid gap-4">
      <div className="grid gap-4 sm:grid-cols-2">
        {/* Governorate / محافظة */}
        <div>
          <label className="mb-2 block text-xs font-bold uppercase tracking-wider text-foreground">
            Governorate / محافظة *
          </label>
          <select
            value={address.governorate}
            onChange={(e) => updateField("governorate", e.target.value)}
            className={`w-full rounded-md border bg-background px-3 py-2 text-sm text-foreground focus:outline-none focus:ring-2 focus:ring-[#C9184A] ${
              errors?.governorate ? "border-red-500" : "border-border"
            }`}
          >
            <option value="">Select Governorate / اختر المحافظة</option>
            {governorates.length > 0
              ? governorates.map((gov) => (
                  <option key={gov.id} value={gov.name}>
                    {gov.name} {gov.cost > 0 ? `(${formatCurrency(gov.cost)} shipping)` : "(free shipping)"}
                  </option>
                ))
              : FALLBACK_GOVERNORATES.map((gov) => (
                  <option key={gov} value={gov}>
                    {gov}
                  </option>
                ))}
          </select>
          {errors?.governorate && (
            <p className="mt-1 text-xs text-red-500 font-medium">{errors.governorate}</p>
          )}
        </div>

        {/* City / مدينة */}
        <Field
          label="City / مدينة *"
          placeholder="e.g. New Cairo, Heliopolis, Nasr City"
          value={address.city}
          onChange={(e) => updateField("city", e.target.value)}
          error={errors?.city}
          required
        />
      </div>

      {/* District / الحي */}
      <Field
        label="District or Neighborhood / الحي *"
        placeholder="e.g. 5th Settlement, El Maadi, Zamalek"
        value={address.district}
        onChange={(e) => updateField("district", e.target.value)}
        error={errors?.district}
        required
      />

      {/* Street address / عنوان الشارع */}
      <Field
        label="Street Address / عنوان الشارع *"
        placeholder="e.g. Building 12, Street 9, Apt 4"
        value={address.streetAddress}
        onChange={(e) => updateField("streetAddress", e.target.value)}
        error={errors?.streetAddress}
        required
      />
    </div>
  );
}
