export type TourCategory = "oneday" | "multiday" | "wine" | "mountain";

export interface ItineraryItem {
  day_number: string;
  title: string;
  description: string;
}

export interface TourGuide {
  name: string | null;
  role: string | null;
  photo: string | null;
}

export interface TourListItem {
  canonical_url?: string | null;
  robots?: string;
  id: number;
  title: string;
  slug: string;
  category: TourCategory | string;
  region: string | null;
  badge: string | null;
  secondary_badge: string | null;
  route_summary: string | null;
  group_size: string | null;
  difficulty_level: string | null;
  start_location: string | null;
  rating: number;
  reviews_count: number;
  short_description: string;
  duration_days: string;
  price: number;
  vehicle_options?: { name: string; capacity: number; rate: number }[];
  vehicle_type?: string | null;
  day_count?: number | null;
  daily_price?: number | null;
  price_type?: "person" | "group" | "vehicle";
  currency: string;
  main_image: string | null;
  thumb_image: string | null;
  image_alt: string;
  is_active: boolean;
  sort_order: number;
  updated_at: string | null;
}

export interface Tour extends TourListItem {
  available_dates?: string[];
  route_distance: string | null;
  route_elevation: string | null;
  transport_type: string | null;
  map_embed_url: string | null;
  route_map_image: string | null;
  guide: TourGuide;
  highlights: string[];
  full_description: string;
  price_secondary: string | null;
  video_url: string | null;
  video_file_url: string | null;
  gallery: string[];
  itinerary: ItineraryItem[];
  included: string[];
  excluded: string[];
  meta_title: string;
  meta_description: string;
  seo_keywords: string[];
  og_title: string;
  og_description: string;
  canonical_url: string | null;
  robots: string;
}

export interface BlogPostListItem {
  id: number;
  title: string;
  slug: string;
  category: string;
  excerpt: string;
  cover_image: string | null;
  thumb_image: string | null;
  image_alt: string;
  author_name: string | null;
  reading_time_minutes: number;
  published_at: string | null;
  updated_at: string | null;
}

export interface BlogPost extends BlogPostListItem {
  content: string;
  meta_title: string;
  meta_description: string;
  seo_keywords: string[];
}

export interface Video {
  id: number;
  tour_id: number | null;
  tour_title: string | null;
  tour_slug: string | null;
  title: string;
  description: string | null;
  video_url: string | null;
  video_file_url: string | null;
  thumbnail: string | null;
  duration_label: string | null;
}

export interface Review {
  id: number;
  tour_id: number | null;
  tour_title: string | null;
  author_name: string;
  author_meta: string | null;
  author_avatar: string | null;
  rating: number;
  text: string;
  is_verified: boolean;
}

export interface Faq {
  id: number;
  tour_id: number | null;
  page: string;
  question: string;
  answer: string;
}

export interface HeroSettings {
  badge: string | null;
  title: string;
  subtitle: string;
  image: string | null;
  trust_badges: string[];
}

export interface AdvantageItem {
  title: string;
  description: string;
  badge: string;
}

export interface LeadMagnetSettings {
  badge: string | null;
  title: string | null;
  subtitle: string | null;
  bullets: string[];
}

export interface HomeSettings {
  advantages: AdvantageItem[];
  lead_magnet: LeadMagnetSettings;
}

export interface AboutStat {
  label: string;
  value: string;
  description: string;
  icon: string;
}

export interface TeamMember {
  name: string;
  role: string;
  experience_badge: string;
  bio: string;
  languages: string;
  quote: string;
  photo: string | null;
}

export interface ValueItem {
  title: string;
  description: string;
}

export interface ProcessStep {
  step_number: string;
  title: string;
  description: string;
}

export interface AboutCtaSettings {
  badge: string | null;
  title: string | null;
  subtitle: string | null;
}

export interface AboutSettings {
  badge: string | null;
  title: string;
  subtitle: string | null;
  story: string | null;
  quote: string | null;
  quote_author: string | null;
  images: string[];
  stats: AboutStat[];
  team: TeamMember[];
  values: ValueItem[];
  process_steps: ProcessStep[];
  cta: AboutCtaSettings;
}

export interface ContactsGalleryItem {
  caption: string;
  image: string | null;
}

export interface ContactSettings {
  phone: string;
  email: string;
  booking_email: string | null;
  address: string;
  address_landmark: string | null;
  working_hours: string | null;
  legal_info: string | null;
  map_lat: string | null;
  map_lng: string | null;
  map_embed_url: string | null;
  gallery: ContactsGalleryItem[];
}

export interface MessengerSettings {
  whatsapp_number: string;
  whatsapp_url: string;
  telegram_bot_enabled?: boolean;
  email_receipts_enabled?: boolean;
  telegram_username: string;
  telegram_url: string;
}

export interface SeoSettings {
  default_meta_title: string | null;
  default_meta_description: string | null;
}

export interface AnalyticsSettings {
  ga_measurement_id: string | null;
  yandex_metrika_id: string | null;
  google_site_verification: string | null;
  yandex_verification: string | null;
}

export interface SiteSettings {
  site_name: string;
  site_tagline: string;
  site_logo: string | null;
  favicon?: string | null;
  footer_description: string | null;
  hero: HeroSettings;
  home: HomeSettings;
  about: AboutSettings;
  contacts: ContactSettings;
  messengers: MessengerSettings;
  seo: SeoSettings;
  analytics?: AnalyticsSettings;
}

export interface InquiryPayload {
  request_id?: string;
  confirmation_email?: string;
  name: string;
  contact_info: string;
  tour_id?: number | null;
  message?: string;
  preferred_channel?: "whatsapp" | "telegram" | "phone";
  preferred_date?: string;
  vehicle_name?: string;
  vehicle_total?: number;
  guests_count?: number;
  website?: string;
}

export interface InquiryRecord {
  id: number;
  name: string;
  contact_info: string;
  tour_id: number | null;
  message: string | null;
  preferred_channel: string | null;
  preferred_date: string | null;
  guests_count: number | null;
  status: string;
  created_at: string | null;
}

export interface InquiryResponse {
  data: InquiryRecord;
  message: string;
}

export interface ApiCollectionResponse<T> {
  data: T[];
}

export interface ApiSingleResponse<T> {
  data: T;
}

export interface ValidationErrorResponse {
  message?: string;
  errors?: Record<string, string[]>;
}
