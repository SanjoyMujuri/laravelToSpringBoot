import { Pipe, PipeTransform } from '@angular/core';

@Pipe({
  name: 'statusBadge',
  standalone: true
})
export class StatusBadgePipe implements PipeTransform {
  transform(statusCode: number): { label: string; class: string } {
    switch (statusCode) {
      case 0:
        return { label: 'Draft Entry', class: 'badge-draft' };
      case 10:
        return { label: 'Final Submitted', class: 'badge-submitted' };
      case 11:
        return { label: 'Enquiry Recommended', class: 'badge-verified' };
      case 15:
        return { label: 'Enquiry Approved', class: 'badge-verified' };
      case 18:
      case 20:
        return { label: 'Verified Accept', class: 'badge-verified' };
      case 25:
      case 26:
        return { label: 'On Hold', class: 'badge-draft' };
      case 30:
        return { label: 'Approved', class: 'badge-approved' };
      case -100:
      case -101:
      case -102:
      case -103:
      case -104:
        return { label: 'Rejected', class: 'badge-rejected' };
      default:
        return { label: `Status (${statusCode})`, class: 'badge-draft' };
    }
  }
}
