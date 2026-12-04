import { ConfigurationPage } from '@pages/backoffice';
import { TrackingPage } from '@pages/yves';
import { UserLoginScenario } from '@scenarios/backoffice';
import { autoWired } from '@utils';
import { inject, injectable } from 'inversify';

/**
 * Puts the Google Analytics settings of the Back Office into the state a tracking test needs, whatever an earlier run or
 * another spec left there, and waits until the storefront renders them.
 */
@injectable()
@autoWired
export class GoogleAnalyticsTrackingSetupScenario {
  @inject(ConfigurationPage) private configurationPage: ConfigurationPage;
  @inject(TrackingPage) private trackingPage: TrackingPage;
  @inject(UserLoginScenario) private userLoginScenario: UserLoginScenario;

  execute = (params: ExecuteParams): void => {
    this.userLoginScenario.execute({ username: params.username, password: params.password });

    this.requireTrackingConsent(params);
    this.applyEventSettings(params);
  };

  private requireTrackingConsent = (params: ExecuteParams): void => {
    this.configurationPage.visitIntegrationsTab(params.trackingConsentTab);
    this.configurationPage.setBooleanSetting(params.consentRequiredSetting, true);
    this.saveConfiguration();

    this.trackingPage.waitForTrackingConsentRequirement(true);
  };

  // Every event is switched on except the given ones.
  private applyEventSettings = (params: ExecuteParams): void => {
    const disabledEvents = params.disabledEvents ?? [];
    const eventStates: Record<string, boolean> = {};

    this.configurationPage.visitIntegrationsTab(params.googleAnalyticsTab);
    this.setMeasurementIdIfMissing(params);

    Object.entries(params.eventSettings).forEach(([eventName, settingKey]): void => {
      const isEventEnabled = !disabledEvents.includes(eventName);

      eventStates[eventName] = isEventEnabled;
      this.configurationPage.setBooleanSetting(settingKey, isEventEnabled);
    });
    this.saveConfiguration();

    this.trackingPage.waitForEventSettings(eventStates);
  };

  // An environment's own Measurement ID is kept: the tests answer the hits themselves, so none reaches Google Analytics.
  // Read from the attribute the server rendered, not from the input, whose value the page's scripts may change.
  private setMeasurementIdIfMissing = (params: ExecuteParams): void => {
    this.configurationPage.getSettingInput(params.measurementIdSetting).then(($input: JQuery<HTMLElement>): void => {
      const isMeasurementIdConfigured = String($input.attr('data-original-value') ?? '') !== '';

      if (!isMeasurementIdConfigured) {
        this.configurationPage.setTextSetting(params.measurementIdSetting, params.measurementId);
      }
    });
  };

  // A save without changes shows no save bar, so there is nothing to wait for.
  private saveConfiguration = (): void => {
    this.configurationPage.getSaveBar().then(($saveBar: JQuery<HTMLElement>): void => {
      if (!$saveBar.is(':visible')) {
        return;
      }

      this.configurationPage.saveConfiguration();
      this.configurationPage.getChangesCount().should('not.be.visible');
    });
  };
}

interface ExecuteParams {
  username: string;
  password: string;
  googleAnalyticsTab: string;
  measurementIdSetting: string;
  measurementId: string;
  // The Back Office setting of each event by event name, e.g. { view_cart: '...:view_cart_event_enabled' }.
  eventSettings: Record<string, string>;
  disabledEvents?: string[];
  trackingConsentTab: string;
  consentRequiredSetting: string;
}
