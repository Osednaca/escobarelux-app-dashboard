import type { Customer, Trip } from './types';

// Synthetic preview records. No Core, provider or mobile API data is consumed.
export const customers: Customer[] = [
  { id: 'DEMO-C001', name: 'Isabella Morgan', email: 'isabella@example.com', initials: 'IM', tier: 'Black', city: 'Beverly Hills', trips: 24, spent: 1486500, lastTrip: '2026-10-05', member: true, points: 3840 },
  { id: 'DEMO-C002', name: 'Alejandro Rivera', email: 'alejandro@example.com', initials: 'AR', tier: 'Gold', city: 'Santa Monica', trips: 16, spent: 824000, lastTrip: '2026-10-04', member: true, points: 2160 },
  { id: 'DEMO-C003', name: 'Charlotte Bennett', email: 'charlotte@example.com', initials: 'CB', tier: 'Silver', city: 'West Hollywood', trips: 8, spent: 382500, lastTrip: '2026-09-28', member: false, points: 860 },
  { id: 'DEMO-C004', name: 'Gabriel Santos', email: 'gabriel@example.com', initials: 'GS', tier: 'Gold', city: 'Pasadena', trips: 12, spent: 695000, lastTrip: '2026-10-03', member: false, points: 1720 },
  { id: 'DEMO-C005', name: 'Olivia Chen', email: 'olivia@example.com', initials: 'OC', tier: 'Black', city: 'Brentwood', trips: 31, spent: 1927500, lastTrip: '2026-10-05', member: true, points: 5210 },
  { id: 'DEMO-C006', name: 'Daniel Brooks', email: 'daniel@example.com', initials: 'DB', tier: 'Silver', city: 'Los Angeles', trips: 3, spent: 119500, lastTrip: '2026-09-02', member: false, points: 420 },
  { id: 'DEMO-C007', name: 'Sofia Laurent', email: 'sofia@example.com', initials: 'SL', tier: 'Gold', city: 'Malibu', trips: 14, spent: 921000, lastTrip: '2026-09-30', member: true, points: 2340 },
  { id: 'DEMO-C008', name: 'Ethan Williams', email: 'ethan@example.com', initials: 'EW', tier: 'Silver', city: 'Culver City', trips: 5, spent: 246000, lastTrip: '2026-09-15', member: false, points: 640 },
];

export const trips: Trip[] = [
  { id: 'DEMO-1500', customer: 'Isabella Morgan', date: '2026-10-05', time: '14:30', pickup: 'Beverly Hills Hotel', dropoff: 'LAX · Terminal 4', service: 'Airport transfer', status: 'Confirmado', amount: 24500, payment: 'Autorizado · ejemplo', source: 'Mobile app' },
  { id: 'DEMO-1501', customer: 'Olivia Chen', date: '2026-10-05', time: '16:00', pickup: 'LAX · Terminal B', dropoff: 'Brentwood', service: 'Airport transfer', status: 'En curso', amount: 28500, payment: 'Pagado · ejemplo', source: 'Mobile app' },
  { id: 'DEMO-1498', customer: 'Alejandro Rivera', date: '2026-10-04', time: '09:15', pickup: 'Santa Monica', dropoff: 'Downtown Los Angeles', service: 'Point to point', status: 'Completado', amount: 18000, payment: 'Pagado · ejemplo', source: 'Admin' },
  { id: 'DEMO-1497', customer: 'Gabriel Santos', date: '2026-10-03', time: '18:00', pickup: 'Pasadena', dropoff: 'Beverly Hills', service: 'Hourly service · 3 h', status: 'Completado', amount: 49500, payment: 'Pagado · ejemplo', source: 'Mobile app' },
  { id: 'DEMO-1502', customer: 'Sofia Laurent', date: '2026-10-06', time: '07:45', pickup: 'Malibu', dropoff: 'LAX · Terminal 6', service: 'Airport transfer', status: 'Pendiente', amount: 32500, payment: 'Preparación pendiente', source: 'Mobile app' },
  { id: 'DEMO-1495', customer: 'Charlotte Bennett', date: '2026-09-28', time: '11:00', pickup: 'West Hollywood', dropoff: 'The Getty Center', service: 'Point to point', status: 'Completado', amount: 15500, payment: 'Pagado · ejemplo', source: 'Admin' },
];

export const money = (minor: number) => new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD', maximumFractionDigits: 0 }).format(minor / 100);
export const number = (value: number) => new Intl.NumberFormat('es-US').format(value);
export const dateLabel = (date: string) => new Intl.DateTimeFormat('es', { day: 'numeric', month: 'short', timeZone: 'UTC' }).format(new Date(`${date}T12:00:00Z`));
