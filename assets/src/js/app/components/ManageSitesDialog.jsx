import { useState, useEffect } from 'react';
import {
  Dialog,
  DialogContent,
  DialogHeader,
  DialogTitle,
} from './ui/dialog';
import { Button } from './ui/button';
import { apiService } from '../lib/api-service';
import { LoadingSpinner } from './LoadingSpinner';
import {
  AlertDialog,
  AlertDialogAction,
  AlertDialogCancel,
  AlertDialogContent,
  AlertDialogDescription,
  AlertDialogFooter,
  AlertDialogHeader,
  AlertDialogTitle,
} from './ui/alert-dialog';

export function ManageSitesDialog({ license, open, onOpenChange, onSiteDeactivated }) {
  const [sites, setSites] = useState([]);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState(null);
  const [deactivatingSiteId, setDeactivatingSiteId] = useState(null);
  const [confirmDialogOpen, setConfirmDialogOpen] = useState(false);
  const [siteToDeactivate, setSiteToDeactivate] = useState(null);

  useEffect(() => {
    if (open && sites.length === 0) {
      fetchSites();
    }
  }, [open]);

  const fetchSites = async () => {
    setLoading(true);
    setError(null);
    try {
      const data = await apiService.getLicenseActivations(license.id);
      setSites(data.sites || []);
    } catch (err) {
      console.error('Failed to fetch sites:', err);
      setError(err.message || 'Failed to load sites');
    } finally {
      setLoading(false);
    }
  };

  const handleDeactivateClick = (site) => {
    setSiteToDeactivate(site);
    setConfirmDialogOpen(true);
  };

  const handleDeactivateConfirm = async () => {
    if (!siteToDeactivate) return;

    setDeactivatingSiteId(siteToDeactivate.id);
    setConfirmDialogOpen(false);

    try {
      await apiService.deactivateSite(license.id, siteToDeactivate.id);
      // Refresh sites list after deactivation.
      await fetchSites();
      // Notify parent component that a site was deactivated.
      if (onSiteDeactivated) {
        onSiteDeactivated();
      }
    } catch (err) {
      console.error('Failed to deactivate site:', err);
      setError(err.message || 'Failed to deactivate site');
    } finally {
      setDeactivatingSiteId(null);
      setSiteToDeactivate(null);
    }
  };

  return (
    <>
      <Dialog open={open} onOpenChange={onOpenChange}>
        <DialogContent className="max-w-2xl">
          <DialogHeader>
            <DialogTitle>Manage Sites</DialogTitle>
          </DialogHeader>

          {loading ? (
            <div className="py-8">
              <LoadingSpinner />
            </div>
          ) : error ? (
            <p className="text-sm text-destructive">{error}</p>
          ) : sites.length === 0 ? (
            <p className="text-sm text-muted-foreground">
              No sites activated for this license.
            </p>
          ) : (
            <div className="space-y-3">
              {sites.map((site) => (
                <div
                  key={site.id}
                  className="flex items-center justify-between p-3 border rounded-lg"
                >
                  <div className="flex-1">
                    <p className="text-sm font-medium">{site.site_name}</p>
                  </div>
                  <Button
                    variant="outline"
                    size="sm"
                    onClick={() => handleDeactivateClick(site)}
                    disabled={deactivatingSiteId === site.id}
                  >
                    {deactivatingSiteId === site.id ? 'Deactivating...' : 'Deactivate'}
                  </Button>
                </div>
              ))}
            </div>
          )}

          <div className="flex justify-end pt-4">
            <Button variant="outline" onClick={() => onOpenChange(false)}>
              Close
            </Button>
          </div>
        </DialogContent>
      </Dialog>

      {/* Confirmation Dialog */}
      <AlertDialog open={confirmDialogOpen} onOpenChange={setConfirmDialogOpen}>
        <AlertDialogContent>
          <AlertDialogHeader>
            <AlertDialogTitle>Deactivate Site?</AlertDialogTitle>
            <AlertDialogDescription>
              Are you sure you want to deactivate "{siteToDeactivate?.site_name}"? 
              This will free up an activation slot for this license.
            </AlertDialogDescription>
          </AlertDialogHeader>
          <AlertDialogFooter>
            <AlertDialogCancel>Cancel</AlertDialogCancel>
            <AlertDialogAction onClick={handleDeactivateConfirm}>
              Deactivate
            </AlertDialogAction>
          </AlertDialogFooter>
        </AlertDialogContent>
      </AlertDialog>
    </>
  );
}

