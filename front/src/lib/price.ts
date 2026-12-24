const currencyAmount = new Intl.NumberFormat("ru-RU", {
  minimumFractionDigits: 0,
  maximumFractionDigits: 2,
});

export function formatPrice(price: number, guests = 1): string {
  return currencyAmount.format((Math.round(price * 100) * guests) / 100);
}

type PriceType = import("@/types/api").TourListItem["price_type"];

export function priceUnit(type: PriceType = "person") {
  return type === "group" ? "за группу" : type === "vehicle" ? "за автомобиль" : "за человека";
}

export function bookingTotal(price: number, type: PriceType, guests: number) {
  return formatPrice(price, type === "group" || type === "vehicle" ? 1 : guests);
}
