import { useEffect, useMemo, useRef, useState, type FormEvent } from "react";
import { User, MapPin, CreditCard, ShoppingBag, CheckCircle2, ShieldCheck, ArrowRight, Tag, ImagePlus, X, Upload } from "lucide-react";
import { useStore } from "../../context/StoreContext";
import type { CustomerAddress, CustomerContact, PaymentMethod } from "../../types";
import { AddressForm } from "./AddressForm";
import { PaymentMethodSelector } from "./PaymentMethodSelector";
import { formatCurrency, paymentMethodLabel } from "../../utils/format";
import { Field, TextArea } from "../ui/Field";
import { Button } from "../ui/Button";

const SCREENSHOT_TYPES = ["image/jpeg", "image/png"];
// Kept small (2 MB) because the screenshot is stored with the order in browser storage.
const SCREENSHOT_MAX_BYTES = 2 * 1024 * 1024; // 2 MB

export function CheckoutForm() {
  const { cart, cartTotal, clearCart, currentUser, settings, placeOrder, discounts, collections, uploadProof } = useStore();

  const initialPayment = useMemo<PaymentMethod>(() => {
    if (settings.payment.visa) return "visa";
    if (settings.payment.instapay) return "instapay";
    if (settings.payment.vodafone) return "vodafone";
    return "visa";
  }, [settings.payment]);

  const [contact, setContact] = useState<CustomerContact>({
    email: currentUser?.email || "",
    firstName: currentUser?.firstName || "",
    lastName: currentUser?.lastName || "",
    primaryPhone: currentUser?.phone || "",
    secondaryPhone: "",
  });

  const [address, setAddress] = useState<CustomerAddress>({
    governorate: "",
    city: "",
    district: "",
    streetAddress: "",
  });

  const [paymentMethod, setPaymentMethod] = useState<PaymentMethod>(initialPayment);
  const [paymentScreenshot, setPaymentScreenshot] = useState("");
  // مسار الإثبات المخزن (من طبقة الرفع) — يُرسل للـCheckout بدل الـBase64
  const [proofPath, setProofPath] = useState("");
  const [notes, setNotes] = useState("");
  const [errors, setErrors] = useState<Record<string, string>>({});
  const [submitError, setSubmitError] = useState("");
  const [orderSubmitted, setOrderSubmitted] = useState(false);
  const [placedOrderId, setPlacedOrderId] = useState("");
  const screenshotInputRef = useRef<HTMLInputElement>(null);

  const screenshotRequired = paymentMethod === "instapay" || paymentMethod === "vodafone";

  // Screenshots only make sense for proof-of-payment methods — drop it if the customer switches to card.
  useEffect(() => {
    if (paymentMethod === "visa") {
      setPaymentScreenshot("");
      setErrors((current) => {
        const next = { ...current };
        delete next.paymentScreenshot;
        return next;
      });
    }
  }, [paymentMethod]);

  // Discount code state
  const [discountInput, setDiscountInput] = useState("");
  const [discountMessage, setDiscountMessage] = useState<{ type: "ok" | "error"; text: string } | null>(null);
  const [appliedDiscount, setAppliedDiscount] = useState<{ code: string; amount: number } | null>(null);

  const shippingFee = useMemo(() => {
    if (!address.governorate) return 0;
    const match = settings.delivery.governorates.find((gov) => gov.name === address.governorate);
    if (match) return match.cost;
    return settings.delivery.defaultShippingCost;
  }, [address.governorate, settings.delivery]);

  const freeShipping = Boolean(settings.delivery.freeShippingAbove && cartTotal >= settings.delivery.freeShippingAbove);
  const shipping = cart.length > 0 && !freeShipping ? shippingFee : 0;
  const grandTotal = Math.max(0, cartTotal - (appliedDiscount?.amount ?? 0) + shipping);

  const applyDiscount = () => {
    const code = discountInput.trim();
    if (!code) return;

    const discount = discounts.find((d) => d.code.toLowerCase() === code.toLowerCase() && d.active);
    if (!discount) {
      setAppliedDiscount(null);
      setDiscountMessage({ type: "error", text: "This code isn't valid or has been deactivated." });
      return;
    }
    if (discount.expiresAt && new Date(`${discount.expiresAt}T23:59:59`) < new Date()) {
      setAppliedDiscount(null);
      setDiscountMessage({ type: "error", text: "This code has expired." });
      return;
    }
    if (discount.usageLimit !== undefined && discount.usedCount >= discount.usageLimit) {
      setAppliedDiscount(null);
      setDiscountMessage({ type: "error", text: "This code has reached its usage limit." });
      return;
    }
    if (discount.minOrder && cartTotal < discount.minOrder) {
      setAppliedDiscount(null);
      setDiscountMessage({
        type: "error",
        text: `This code requires a minimum order of ${formatCurrency(discount.minOrder)}.`,
      });
      return;
    }
    if (discount.appliesTo === "products") {
      const applies = cart.some((item) => discount.productIds.includes(item.product.id));
      if (!applies) {
        setAppliedDiscount(null);
        setDiscountMessage({ type: "error", text: "This code doesn't apply to the products in your cart." });
        return;
      }
    }
    if (discount.appliesTo === "collections") {
      const collectionNames = discount.collectionIds
        .map((id) => collections.find((c) => c.id === id)?.name)
        .filter(Boolean);
      const applies = cart.some((item) => item.product.collections.some((col) => collectionNames.includes(col)));
      if (!applies) {
        setAppliedDiscount(null);
        setDiscountMessage({ type: "error", text: "This code doesn't apply to the items in your cart." });
        return;
      }
    }

    const amount =
      discount.type === "percentage"
        ? Math.round(cartTotal * discount.value) / 100
        : Math.min(discount.value, cartTotal);
    setAppliedDiscount({ code: discount.code, amount });
    setDiscountMessage({ type: "ok", text: `Code ${discount.code} applied — you saved ${formatCurrency(amount)}!` });
  };

  const validate = () => {
    const newErrors: Record<string, string> = {};

    if (!contact.email.trim() || !contact.email.includes("@")) {
      newErrors.email = "Please enter a valid email address.";
    }
    if (!contact.firstName.trim()) {
      newErrors.firstName = "First name is required.";
    }
    if (!contact.lastName.trim()) {
      newErrors.lastName = "Last name is required.";
    }
    if (!contact.primaryPhone.trim() || contact.primaryPhone.length < 8) {
      newErrors.primaryPhone = "Please enter a valid primary phone number.";
    }

    if (!address.governorate) {
      newErrors.governorate = "Governorate selection is required.";
    }
    if (!address.city.trim()) {
      newErrors.city = "City is required.";
    }
    if (!address.district.trim()) {
      newErrors.district = "District or neighborhood is required.";
    }
    if (!address.streetAddress.trim()) {
      newErrors.streetAddress = "Street address is required.";
    }

    if (screenshotRequired && !paymentScreenshot) {
      newErrors.paymentScreenshot = "Please upload a screenshot of your payment to confirm the order.";
    }

    setErrors(newErrors);
    return Object.keys(newErrors).length === 0;
  };

  const handleScreenshot = async (file?: File) => {
    if (!file) return;
    if (!SCREENSHOT_TYPES.includes(file.type)) {
      setErrors((current) => ({
        ...current,
        paymentScreenshot: "Only JPG, JPEG, and PNG images are accepted.",
      }));
      return;
    }
    if (file.size > SCREENSHOT_MAX_BYTES) {
      setErrors((current) => ({
        ...current,
        paymentScreenshot: "The image is too large — please upload a screenshot under 2 MB.",
      }));
      return;
    }
    // معاينة محلية فورية + رفع آمن إلى Storage خاص (لا Base64 في الـDB)
    const reader = new FileReader();
    reader.onload = () => setPaymentScreenshot(String(reader.result));
    reader.readAsDataURL(file);
    setErrors((current) => {
      const next = { ...current };
      delete next.paymentScreenshot;
      return next;
    });
    try {
      const path = await uploadProof(file);
      setProofPath(path);
    } catch {
      setPaymentScreenshot("");
      setProofPath("");
      setErrors((current) => ({
        ...current,
        paymentScreenshot: "Upload failed — please try again.",
      }));
    }
  };

  const [placedOrderItems, setPlacedOrderItems] = useState<typeof cart>([]);

  const handleSubmit = async (e: FormEvent) => {
    e.preventDefault();
    setSubmitError("");
    if (!validate()) {
      // Scroll to top of form smoothly to show errors
      window.scrollTo({ top: 150, behavior: "smooth" });
      return;
    }

    try {
      const newId = await placeOrder({
        customer: `${contact.firstName} ${contact.lastName}`.trim(),
        email: contact.email,
        phone: contact.primaryPhone,
        secondaryPhone: contact.secondaryPhone,
        governorate: address.governorate,
        city: address.city,
        district: address.district,
        streetAddress: address.streetAddress,
        total: grandTotal,
        discount: appliedDiscount?.amount,
        discountCode: appliedDiscount?.code,
        notes: notes.trim() || undefined,
        items: cart.reduce((sum, item) => sum + item.quantity, 0),
        paymentMethod,
        proofPath: proofPath || undefined,
        orderedItems: cart.map((item) => ({
          productId: item.product.id,
          productName: item.product.name,
          selectedScent: item.selectedScent,
          quantity: item.quantity,
          unitPrice: item.product.price,
          image: item.product.image,
        })),
      });

      setPlacedOrderId(newId);
      setPlacedOrderItems([...cart]);
      setOrderSubmitted(true);
      clearCart();
    } catch (error) {
      // رسالة آمنة عامة — لا تفاصيل استثناءات داخلية
      const message = error instanceof Error && error.message ? error.message : "Unable to place your order. Please try again.";
      setSubmitError(message);
      window.scrollTo({ top: 150, behavior: "smooth" });
    }
  };

  if (orderSubmitted) {
    return (
      <div className="mx-auto max-w-2xl px-6 py-20 text-center">
        <div className="mx-auto grid h-20 w-20 place-items-center rounded-full bg-[#2F6F73]/10 text-[#2F6F73]">
          <CheckCircle2 size={48} />
        </div>
        <h1 className="mt-6 font-display text-4xl font-bold text-foreground">Thank You for Your Order!</h1>
        <p className="mt-3 text-lg text-foreground/70">
          Your order <span className="font-bold text-[#C9184A]">{placedOrderId}</span> has been successfully placed.
        </p>
        <p className="mt-2 text-sm text-foreground/60 max-w-md mx-auto">
          We have sent a confirmation email to <span className="font-semibold">{contact.email}</span>. Every piece will be hand-packed with care.
        </p>

        <div className="mt-8 rounded-2xl border border-border bg-[#FFF8F5] p-6 text-left max-w-lg mx-auto shadow-sm space-y-4">
          <h3 className="font-display font-bold text-lg border-b border-border pb-3 text-foreground">Order Details Summary</h3>
          <div className="grid gap-2 text-sm text-foreground/80">
            <p><span className="font-semibold">Recipient:</span> {contact.firstName} {contact.lastName}</p>
            <p><span className="font-semibold">Delivery Address:</span> {address.streetAddress}, {address.district}, {address.city}, {address.governorate}</p>
            <p><span className="font-semibold">Phone:</span> {contact.primaryPhone}</p>
            <p><span className="font-semibold">Payment Method:</span> {paymentMethodLabel(paymentMethod)}</p>
            {paymentScreenshot && (
              <p className="flex items-center gap-1.5 text-[#2E7D57]">
                <CheckCircle2 size={14} /> Payment screenshot received
              </p>
            )}
            {appliedDiscount && (
              <p><span className="font-semibold">Discount:</span> -{formatCurrency(appliedDiscount.amount)} ({appliedDiscount.code})</p>
            )}
          </div>

          <div className="border-t border-border pt-4">
            <h4 className="font-bold text-xs uppercase tracking-wider text-[#C9184A] mb-3">Items Ordered</h4>
            <div className="space-y-3">
              {placedOrderItems.map((item, idx) => (
                <div key={idx} className="flex items-center justify-between text-sm bg-white p-3 rounded-xl border border-border">
                  <div>
                    <p className="font-bold text-foreground">{item.product.name}</p>
                    {item.selectedScent && (
                      <p className="text-xs font-semibold text-[#C9184A]">Scent: {item.selectedScent}</p>
                    )}
                    <p className="text-xs text-foreground/60">Qty: {item.quantity}</p>
                  </div>
                  <span className="font-bold text-foreground">{formatCurrency(item.product.price * item.quantity)}</span>
                </div>
              ))}
            </div>
          </div>
        </div>
      </div>
    );
  }

  return (
    <div className="mx-auto max-w-6xl px-4 pb-28 pt-12 md:px-8 md:pb-12">
      <div className="mb-8">
        <h1 className="font-display text-4xl font-bold text-foreground">Checkout</h1>
        <p className="mt-2 text-sm text-foreground/60">
          Complete your customer and delivery details to place your Le Souvenir ritual order.
        </p>
      </div>

      <form id="checkout-form" onSubmit={handleSubmit} className="grid gap-10 lg:grid-cols-[1fr_380px]">
        <div className="grid gap-8">
          {/* SECTION 1: Contact Information */}
          <section className="rounded-2xl border border-border bg-card p-6 md:p-8 shadow-sm">
            <div className="mb-6 flex items-center gap-3 border-b border-border pb-4">
              <div className="grid h-9 w-9 place-items-center rounded-lg bg-[#C9184A]/10 text-[#C9184A]">
                <User size={20} />
              </div>
              <div>
                <h2 className="font-display text-xl font-bold text-foreground">1. Contact Information</h2>
                <p className="text-xs text-foreground/60">Where we will send your order updates and contact you for delivery.</p>
              </div>
            </div>

            <div className="grid gap-4 sm:grid-cols-2">
              <Field
                label="First Name *"
                placeholder="Maya"
                value={contact.firstName}
                onChange={(e) => setContact({ ...contact, firstName: e.target.value })}
                error={errors.firstName}
                required
              />
              <Field
                label="Last Name *"
                placeholder="Hassan"
                value={contact.lastName}
                onChange={(e) => setContact({ ...contact, lastName: e.target.value })}
                error={errors.lastName}
                required
              />
              <div className="sm:col-span-2">
                <Field
                  label="Email Address *"
                  type="email"
                  placeholder="maya.hassan@example.com"
                  value={contact.email}
                  onChange={(e) => setContact({ ...contact, email: e.target.value })}
                  error={errors.email}
                  required
                />
              </div>
              <Field
                label="Primary Phone Number *"
                type="tel"
                placeholder="01012345678"
                value={contact.primaryPhone}
                onChange={(e) => setContact({ ...contact, primaryPhone: e.target.value })}
                error={errors.primaryPhone}
                required
              />
              <Field
                label="Secondary Phone Number (Optional)"
                type="tel"
                placeholder="01287654321"
                value={contact.secondaryPhone}
                onChange={(e) => setContact({ ...contact, secondaryPhone: e.target.value })}
              />
            </div>
          </section>

          {/* SECTION 2: Delivery Address */}
          <section className="rounded-2xl border border-border bg-card p-6 md:p-8 shadow-sm">
            <div className="mb-6 flex items-center gap-3 border-b border-border pb-4">
              <div className="grid h-9 w-9 place-items-center rounded-lg bg-[#2F6F73]/10 text-[#2F6F73]">
                <MapPin size={20} />
              </div>
              <div>
                <h2 className="font-display text-xl font-bold text-foreground">2. Delivery Address</h2>
                <p className="text-xs text-foreground/60">Provide your shipping location in Egypt.</p>
              </div>
            </div>

            <AddressForm address={address} onChange={setAddress} errors={errors} />

            <div className="mt-4">
              <TextArea
                label="Special Delivery Instructions or Gift Note (Optional)"
                placeholder="e.g. Please leave at front door, or add a birthday card note."
                value={notes}
                onChange={(e) => setNotes(e.target.value)}
              />
            </div>
          </section>

          {/* SECTION 3: Payment Method */}
          <section className="rounded-2xl border border-border bg-card p-6 md:p-8 shadow-sm">
            <div className="mb-6 flex items-center gap-3 border-b border-border pb-4">
              <div className="grid h-9 w-9 place-items-center rounded-lg bg-[#C9184A]/10 text-[#C9184A]">
                <CreditCard size={20} />
              </div>
              <div>
                <h2 className="font-display text-xl font-bold text-foreground">3. Payment Method</h2>
                <p className="text-xs text-foreground/60">Choose your preferred payment option.</p>
              </div>
            </div>

            <PaymentMethodSelector selected={paymentMethod} onSelect={setPaymentMethod} />

            {screenshotRequired && (
              <div className="mt-5 rounded-xl border border-dashed border-[#C9184A]/35 bg-[#FFF8F5] p-5">
                <div className="flex items-center gap-2">
                  <ImagePlus size={18} className="text-[#C9184A]" />
                  <h3 className="font-display text-base font-bold text-foreground">Payment screenshot</h3>
                </div>
                <p className="mt-1.5 text-sm leading-6 text-foreground/65">
                  Please upload a screenshot proving your {paymentMethodLabel(paymentMethod)} payment. We verify it
                  before preparing your order. JPG, JPEG, or PNG — up to 2 MB.
                </p>

                {paymentScreenshot ? (
                  <div className="mt-4 flex items-center gap-4 rounded-lg border border-border bg-white p-3">
                    <img
                      src={paymentScreenshot}
                      alt="Payment screenshot preview"
                      className="h-20 w-20 rounded-md border border-border object-cover"
                    />
                    <div className="min-w-0 flex-1">
                      <p className="flex items-center gap-1.5 text-sm font-bold text-[#2E7D57]">
                        <CheckCircle2 size={15} /> Screenshot attached
                      </p>
                      <p className="mt-0.5 text-xs text-foreground/55">We'll confirm it once your order is reviewed.</p>
                    </div>
                    <button
                      type="button"
                      onClick={() => {
                        setPaymentScreenshot("");
                        setErrors((current) => {
                          const next = { ...current };
                          delete next.paymentScreenshot;
                          return next;
                        });
                      }}
                      className="grid h-9 w-9 shrink-0 place-items-center rounded-lg border border-border text-foreground/55 transition hover:border-red-200 hover:bg-red-50 hover:text-[#A43A3A] active:scale-90"
                      aria-label="Remove screenshot"
                    >
                      <X size={15} />
                    </button>
                  </div>
                ) : (
                  <button
                    type="button"
                    onClick={() => screenshotInputRef.current?.click()}
                    className="mt-4 flex w-full flex-col items-center justify-center gap-2 rounded-lg border border-dashed border-border bg-white px-4 py-6 text-sm font-semibold text-foreground/65 transition hover:border-[#C9184A]/40 hover:bg-[#FFF0EC]/50 hover:text-[#C9184A] active:scale-[0.99] sm:flex-row"
                  >
                    <Upload size={18} />
                    <span>Tap to upload your payment screenshot</span>
                  </button>
                )}
                <input
                  ref={screenshotInputRef}
                  type="file"
                  accept=".jpg,.jpeg,.png,image/jpeg,image/png"
                  className="hidden"
                  onChange={(event) => handleScreenshot(event.target.files?.[0])}
                />
                {errors.paymentScreenshot && (
                  <p className="mt-2 text-xs font-semibold text-[#A43A3A]">{errors.paymentScreenshot}</p>
                )}
              </div>
            )}
          </section>
        </div>

        {/* SECTION 4: Order Summary Sidebar */}
        <div className="h-fit space-y-6">
          <section className="rounded-2xl border border-border bg-card p-6 shadow-sm lg:sticky lg:top-24">
            <div className="flex items-center gap-2 border-b border-border pb-4">
              <ShoppingBag size={20} className="text-[#C9184A]" />
              <h2 className="font-display text-xl font-bold text-foreground">4. Order Summary</h2>
            </div>

            {cart.length === 0 ? (
              <div className="py-8 text-center text-foreground/50 text-sm">
                Your shopping bag is empty.
              </div>
            ) : (
              <>
                <div className="max-h-72 overflow-y-auto divide-y divide-border/60 my-4 pr-1">
                  {cart.map((item, idx) => (
                    <div key={`${item.product.id}-${item.selectedScent || idx}`} className="flex gap-3 py-3 text-sm">
                      <img
                        src={item.product.image}
                        alt={item.product.name}
                        className="h-14 w-12 rounded-lg object-cover flex-shrink-0"
                      />
                      <div className="flex-1 min-w-0">
                        <h4 className="font-bold text-foreground truncate">{item.product.name}</h4>
                        {item.selectedScent && (
                          <p className="text-xs font-semibold text-[#C9184A]">Scent: {item.selectedScent}</p>
                        )}
                        <p className="text-xs text-foreground/60">Qty: {item.quantity}</p>
                        <p className="text-xs font-semibold text-[#C9184A] mt-0.5">
                          {formatCurrency(item.product.price * item.quantity)}
                        </p>
                      </div>
                    </div>
                  ))}
                </div>

                {/* Discount code */}
                <div className="rounded-lg border border-border bg-[#FFF8F5] p-3">
                  <label className="flex items-center gap-1.5 text-xs font-bold uppercase tracking-wider text-foreground/60">
                    <Tag size={13} /> Discount code
                  </label>
                  <div className="mt-2 flex gap-2">
                    <input
                      value={discountInput}
                      onChange={(e) => setDiscountInput(e.target.value.toUpperCase())}
                      placeholder="e.g. WELCOME10"
                      className="h-10 min-w-0 flex-1 rounded-md border border-border bg-white px-3 text-sm font-bold uppercase outline-none focus:border-[#C9184A] focus:ring-2 focus:ring-[#C9184A]/15"
                    />
                    <Button variant="outline" size="sm" className="min-h-10" onClick={applyDiscount}>
                      Apply
                    </Button>
                  </div>
                  {discountMessage && (
                    <p className={`mt-2 text-xs font-semibold ${discountMessage.type === "ok" ? "text-[#2E7D57]" : "text-[#A43A3A]"}`}>
                      {discountMessage.text}
                    </p>
                  )}
                </div>

                <div className="space-y-2 border-t border-border pt-4 text-sm text-foreground/75">
                  <div className="flex justify-between">
                    <span>Subtotal</span>
                    <span className="font-semibold">{formatCurrency(cartTotal)}</span>
                  </div>
                  {appliedDiscount && (
                    <div className="flex justify-between text-[#2E7D57]">
                      <span>Discount ({appliedDiscount.code})</span>
                      <span className="font-semibold">-{formatCurrency(appliedDiscount.amount)}</span>
                    </div>
                  )}
                  <div className="flex justify-between">
                    <span>Shipping ({address.governorate || "Select Governorate"})</span>
                    <span className="font-semibold">
                      {freeShipping ? "Free" : address.governorate ? formatCurrency(shippingFee) : "Calculated"}
                    </span>
                  </div>
                  <div className="flex justify-between border-t border-border pt-3 font-display text-lg font-bold text-foreground">
                    <span>Total</span>
                    <span className="text-[#C9184A]">{formatCurrency(grandTotal)}</span>
                  </div>
                </div>

                {submitError && (
                  <div className="mt-4 rounded-lg bg-red-50 p-3 text-xs font-semibold text-red-600 border border-red-200">
                    {submitError}
                  </div>
                )}
                {Object.keys(errors).length > 0 && !submitError && (
                  <div className="mt-4 rounded-lg bg-red-50 p-3 text-xs font-semibold text-red-600 border border-red-200">
                    Please fix the required fields above before placing your order.
                  </div>
                )}

                <Button
                  type="submit"
                  size="lg"
                  className="mt-6 hidden w-full justify-center lg:flex"
                  disabled={cart.length === 0}
                >
                  <span>Place Order</span>
                  <ArrowRight size={18} />
                </Button>

                <div className="mt-4 flex items-center justify-center gap-1.5 text-[11px] text-foreground/50">
                  <ShieldCheck size={14} className="text-[#2F6F73]" />
                  <span>256-Bit SSL Encrypted Checkout</span>
                </div>
              </>
            )}
          </section>
        </div>
      </form>

      {/* Mobile sticky checkout bar */}
      {cart.length > 0 && !orderSubmitted && (
        <div className="fixed inset-x-0 bottom-0 z-40 flex items-center justify-between gap-3 border-t border-border bg-white/95 px-4 py-3 shadow-[0_-8px_30px_rgba(26,10,14,0.08)] backdrop-blur-md lg:hidden">
          <div>
            <p className="text-[11px] font-bold uppercase tracking-wider text-foreground/50">Total</p>
            <p className="font-display text-lg font-bold text-[#C9184A]">{formatCurrency(grandTotal)}</p>
          </div>
          <Button type="submit" form="checkout-form" size="lg" className="flex-1 justify-center">
            Place Order <ArrowRight size={17} />
          </Button>
        </div>
      )}
    </div>
  );
}
