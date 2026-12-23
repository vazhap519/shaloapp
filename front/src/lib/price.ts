const currencyAmount = new Intl.NumberFormat("ru-RU", {
  minimumFractionDigits: 0,
  maximumFractionDigits: 2,
});

export function formatPrice(price: number, guests = 1): string {
  return currencyAmount.format((Math.round(price * 100) * guests) / 100);
}

